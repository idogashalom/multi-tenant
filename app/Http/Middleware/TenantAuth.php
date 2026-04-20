<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TenantAuth
{
    /**
     * Ensure the current tenant request has an authenticated staff user.
     *
     * This middleware checks a simple session-based tenant login state.
     */
    public function handle(Request $request, Closure $next)
    {
        if (! $request->session()->has('tenant_user_id')) {
            return redirect()->route('login')->with('error', 'Please login to continue.');
        }

        return $next($request);
    }
}
