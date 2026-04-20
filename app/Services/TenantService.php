<?php

namespace App\Services;

use App\Models\GlobalBusiness;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TenantService
{
    /**
     * Create the tenant record and provision its database.
     *
     * This method wraps all tenant onboarding steps in one reusable service.
     */
    public function createTenant(array $data): Tenant
    {
        if (empty($data['database_name'])) {
            $data['database_name'] = $this->generateUniqueDatabaseName();
        }

        $tenant = Tenant::create($data);

        try {
            $this->createTenantDatabase($tenant);
            $this->configureTenantConnection($tenant);
            $this->runTenantMigrations($tenant);
        } catch (\Throwable $exception) {
            // If anything fails during provisioning, remove the central tenant record
            // so we do not leave an inconsistent onboarding state.
            $tenant->delete();

            throw $exception;
        }

        return $tenant;
    }

    /**
     * Full mobile onboarding: tenant row, global search entry, physical DB, owner user, API token.
     *
     * @return array{tenant: Tenant, global_business: GlobalBusiness, user: User, token: string}
     */
    public function onboardRegisteredBusiness(array $payload): array
    {
        $subdomain = $this->generateUniqueSubdomain($payload['business_name']);
        $databaseName = $this->generateUniqueDatabaseName();
        $syntheticHost = (string) config('tenant.synthetic_domain', 'povrate.local');
        $syntheticDomain = $subdomain . '.' . $syntheticHost;

        $tenant = new Tenant([
            'business_name' => $payload['business_name'],
            'subdomain' => $subdomain,
            'domain' => $syntheticDomain,
            'database_name' => $databaseName,
            'trial_ends_at' => now()->addDays(7),
        ]);

        $globalBusiness = null;

        try {
            $tenant->save();

            $globalBusiness = GlobalBusiness::create([
                'tenant_id' => $tenant->id,
                'is_registered' => true,
                'name' => $payload['business_name'],
                'description' => $payload['description'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'address' => $payload['address'] ?? null,
                'phone' => $payload['phone'] ?? null,
                'metadata' => $payload['metadata'] ?? null,
            ]);

            $this->createTenantDatabase($tenant);
            $this->configureTenantConnection($tenant);
            $this->runTenantMigrations($tenant);

            // Seed minimal tenant-local defaults. These do not affect API responses.
            try {
                DB::connection('tenant')->table('settings')->insertOrIgnore([
                    'key' => 'app',
                    'value' => json_encode([
                        'name' => $payload['business_name'],
                        'created_via' => 'onboarding',
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::connection('tenant')->table('businesses')->insert([
                    'name' => $payload['business_name'],
                    'description' => $payload['description'] ?? null,
                    'latitude' => $payload['latitude'] ?? null,
                    'longitude' => $payload['longitude'] ?? null,
                    'address' => $payload['address'] ?? null,
                    'phone' => $payload['phone'] ?? null,
                    'metadata' => $payload['metadata'] ? json_encode($payload['metadata']) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Throwable $e) {
                Log::info('TenantService: default tenant seed skipped: ' . $e->getMessage());
            }

            $user = User::create([
                'name' => $payload['owner_name'],
                'email' => $payload['owner_email'] ?? null,
                'password' => Hash::make($payload['owner_password']),
                'role' => 'owner',
            ]);

            $token = $user->createToken('mobile')->plainTextToken;

            return [
                'tenant' => $tenant->fresh(),
                'global_business' => $globalBusiness->fresh(),
                'user' => $user,
                'token' => $token,
            ];
        } catch (\Throwable $e) {
            if ($globalBusiness) {
                $globalBusiness->delete();
            }

            if ($tenant->exists) {
                $tenant->delete();
            }

            throw $e;
        }
    }

    public function generateUniqueDatabaseName(): string
    {
        do {
            $uuid = Str::lower((string) Str::uuid());
            $name = 'pov_tenant_' . str_replace('-', '', $uuid);
        } while (Tenant::query()->where('database_name', $name)->exists());

        return $name;
    }

    public function generateUniqueSubdomain(string $businessName): string
    {
        $base = Str::slug(Str::limit($businessName, 40, '')) ?: 'business';
        $base = Str::limit($base, 48, '');

        do {
            $candidate = $base . '-' . Str::lower(Str::random(4));
        } while (Tenant::query()->where('subdomain', $candidate)->exists());

        return $candidate;
    }

    /**
     * Create the physical tenant database.
     *
     * This uses the central database connection to issue a CREATE DATABASE statement.
     */
    public function createTenantDatabase(Tenant $tenant): void
    {
        if (Config::get('database.connections.mysql.driver') !== 'mysql') {
            throw new \RuntimeException(
                'Provisioning isolated tenant databases requires mysql as the central metadata connection driver.',
            );
        }

        $database = $tenant->database_name;
        $charset = Config::get('database.connections.mysql.charset', 'utf8mb4');
        $collation = Config::get('database.connections.mysql.collation', 'utf8mb4_unicode_ci');

        $sql = sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s',
            str_replace('`', '``', $database),
            $charset,
            $collation,
        );

        DB::connection('mysql')->statement($sql);
    }

    /**
     * Configure the tenant database connection for the current request.
     *
     * This updates the runtime database config so that tenant models and queries
     * use the tenant database.
     */
    public function configureTenantConnection(Tenant $tenant): void
    {
        $currentDatabase = (string) Config::get('database.connections.tenant.database', '');
        $targetDatabase = (string) $tenant->database_name;

        // Always ensure default points at the tenant connection for the remainder of this request.
        Config::set('database.default', 'tenant');

        // If we're already configured for this tenant DB, avoid repeated purges/reconnects.
        if ($currentDatabase === $targetDatabase && DB::connection('tenant')) {
            return;
        }

        Config::set('database.connections.tenant', array_merge(
            Config::get('database.connections.mysql', []),
            ['database' => $targetDatabase],
        ));

        // Force Laravel to forget any existing tenant connection state.
        try {
            DB::purge('tenant');
            DB::reconnect('tenant');
        } catch (\Exception $e) {
            Log::warning('TenantService: Could not reconnect to tenant database: ' . $e->getMessage());
        }
    }

    /**
     * Run tenant-specific migrations on the newly created tenant database.
     *
     * The migrations are stored in a separate folder so they never run against
     * the central shared database.
     */
    public function runTenantMigrations(Tenant $tenant): void
    {
        $this->configureTenantConnection($tenant);

        Artisan::call('migrate', [
            '--path' => 'database/tenant_migrations',
            '--database' => 'tenant',
            '--force' => true,
        ]);
    }
}
