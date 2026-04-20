<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\TenantService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class IdentifyTenant
{
    public function __construct(
        protected TenantService $tenantService,
    ) {}

    /**
     * Identify the tenant from headers, subdomain, or host, then switch the default database.
     */
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();

        Log::info('IdentifyTenant: host '.$host);

        $tenant = Tenant::findForRequest($request);

        if (! $tenant && (str_contains($host, 'localhost') || $host === '127.0.0.1')) {
            $parts = explode('.', $host);
            if (count($parts) > 1 && ($parts[1] === 'localhost' || $host === '127.0.0.1')) {
                $tenant = Tenant::query()->first();
                Log::info('IdentifyTenant: localhost fallback to first tenant');
            }
        }

        if (! $tenant && app()->environment('local') && $request->query('tenant')) {
            $tenantId = $request->query('tenant');
            if (is_numeric($tenantId)) {
                $tenant = Tenant::query()->whereKey((int) $tenantId)->first();
                Log::info('IdentifyTenant: local ?tenant= query fallback');
            }
        }

        if (! $tenant && app()->environment('local')) {
            $tenant = Tenant::query()->first();
            if ($tenant) {
                Log::info('IdentifyTenant: local environment first-tenant fallback');
            }
        }

        if (! $tenant) {
            Log::warning('IdentifyTenant: tenant not resolved for host '.$host);

            return $this->deny($request);
        }

        Log::info('IdentifyTenant: resolved tenant '.$tenant->id.' '.$tenant->business_name);

        try {
            $this->tenantService->configureTenantConnection($tenant);
        } catch (\Throwable $e) {
            Log::error('IdentifyTenant: connection error '.$e->getMessage());

            return $this->deny($request, message: 'Tenant connection failed', status: 500);
        }

        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }

    protected function deny(Request $request, string $message = 'Tenant not found', int $status = 404)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], $status);
        }

        abort($status, $message);
    }
}
