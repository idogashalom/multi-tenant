<?php

use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tenants:migrate {--force : Run migrations without confirmation}', function () {
    $force = (bool) $this->option('force');

    /** @var TenantService $tenantService */
    $tenantService = app(TenantService::class);

    $tenants = Tenant::query()->orderBy('id')->get();

    if ($tenants->isEmpty()) {
        $this->info('No tenants found.');

        return;
    }

    $this->info('Migrating tenant databases for '.$tenants->count().' tenant(s)...');

    $failed = 0;

    foreach ($tenants as $tenant) {
        $this->line('→ Tenant #'.$tenant->id.' ('.$tenant->database_name.')');

        try {
            $tenantService->configureTenantConnection($tenant);

            Artisan::call('migrate', [
                '--path' => 'database/tenant_migrations',
                '--database' => 'tenant',
                '--force' => $force,
            ]);

            $this->info(trim(Artisan::output()));
        } catch (Throwable $e) {
            $failed++;
            $this->error('Failed for tenant #'.$tenant->id.': '.$e->getMessage());
        } finally {
            // Clean up between tenants to avoid connection bleed.
            try {
                DB::purge('tenant');
            } catch (Throwable) {
                // ignore
            }
        }
    }

    if ($failed > 0) {
        $this->error('Tenant migration completed with '.$failed.' failure(s).');

        return;
    }

    $this->info('Tenant migration completed successfully.');
})->purpose('Run tenant migrations for every tenant database');
