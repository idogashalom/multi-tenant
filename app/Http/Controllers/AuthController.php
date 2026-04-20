<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        protected TenantService $tenantService,
    ) {}

    /**
     * Show the tenant login form.
     */
    public function showLoginForm()
    {
        return view('auth.portal');
    }

    /**
     * Handle tenant staff login.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->merge(['identifier' => $request->input('identifier', $request->input('email'))]);

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], [
            'identifier' => 'Email or Business Name',
        ]);

        $validated['identifier'] = trim($validated['identifier']);

        $user = $this->resolveTenantUserByIdentifier($validated['identifier'], $request);

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['identifier' => 'Invalid login credentials.'])->withInput();
        }

        $request->session()->put('tenant_user_id', $user->id);
        $request->session()->put('tenant_user_name', $user->name);

        return redirect()->route('dashboard');
    }

    private function resolveTenantUserByIdentifier(string $identifier, Request $request): ?User
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::where('email', $identifier)->first();
        }

        // For business name, find the tenant and switch connection (case insensitive)
        $tenant = Tenant::query()->whereRaw('LOWER(business_name) = LOWER(?)', [$identifier])->first();
        if ($tenant) {
            $this->tenantService->configureTenantConnection($tenant);
            return User::where('role', 'owner')->first();
        }

        return null;
    }

    /**
     * Log the current tenant staff out.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['tenant_user_id', 'tenant_user_name']);

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}
