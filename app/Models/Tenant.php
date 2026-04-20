<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

#[Fillable(['business_name', 'subdomain', 'domain', 'database_name', 'trial_ends_at'])]
class Tenant extends Model
{
    use HasFactory;

    /**
     * The central shared database connection that stores tenant metadata.
     */
    protected $connection = 'mysql';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
        ];
    }

    /**
     * Resolve the tenant for the current HTTP request using headers, subdomain, or host.
     */
    public static function findForRequest(Request $request): ?self
    {
        $headerId = $request->header('X-Tenant-ID')
            ?? $request->header('X-Tenant-Id')
            ?? $request->header('Tenant-Id')
            ?? $request->header('tenant_id');

        if ($headerId !== null && $headerId !== '' && ctype_digit((string) $headerId)) {
            $id = (int) $headerId;

            return Cache::remember(
                'tenant:id:'.$id,
                now()->addMinutes(5),
                fn () => static::query()->whereKey($id)->first(),
            );
        }

        $slug = $request->header('X-Tenant-Subdomain')
            ?? $request->header('Tenant-Subdomain')
            ?? $request->header('tenant_subdomain');

        if (is_string($slug) && $slug !== '') {
            $slug = Str::lower($slug);

            return Cache::remember(
                'tenant:subdomain:'.$slug,
                now()->addMinutes(5),
                fn () => static::query()->where('subdomain', $slug)->first(),
            );
        }

        $host = $request->getHost();
        $parent = config('tenant.parent_domain');

        if (is_string($parent) && $parent !== '' && str_ends_with($host, $parent) && $host !== $parent) {
            $suffix = '.'.$parent;
            $sub = substr($host, 0, -strlen($suffix));

            if ($sub !== '') {
                $sub = Str::lower($sub);

                $tenant = Cache::remember(
                    'tenant:subdomain:'.$sub,
                    now()->addMinutes(5),
                    fn () => static::query()->where('subdomain', $sub)->first(),
                );

                return $tenant ?: null;
            }
        }

        return Cache::remember(
            'tenant:domain:'.$host,
            now()->addMinutes(5),
            fn () => static::query()->where('domain', $host)->first(),
        );
    }

    public function globalBusinesses(): HasMany
    {
        return $this->hasMany(GlobalBusiness::class);
    }

    /**
     * The tenant database is created dynamically and referenced at runtime.
     */
    public function getTenantConnectionName(): string
    {
        return 'tenant';
    }
}
