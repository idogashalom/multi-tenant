<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TenantController extends Controller
{
    /**
     * Tenant service instance used to encapsulate tenant onboarding logic.
     */
    protected TenantService $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Show the registration form for a new business tenant.
     *
     * This form runs in the central shared database and lets a new tenant
     * request their own isolated database.
     */
    public function create()
    {
        return view('register-business');
    }

    /**
     * Handle onboarding a new tenant.
     *
     * This validates the request, stores the tenant in the central DB,
     * creates the tenant database, and runs the tenant migrations.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9.-]+$/', 'unique:tenants,domain'],
            'database_name' => ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_]+$/', 'unique:tenants,database_name'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'owner_password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        if (empty($validated['database_name'])) {
            unset($validated['database_name']);
        }

        $tenant = $this->tenantService->createTenant($validated);

        $user = User::create([
            'name' => $validated['business_name'],
            'email' => $validated['owner_email'] ?? null,
            'password' => Hash::make($validated['owner_password']),
            'role' => 'owner',
        ]);

        $request->session()->put('tenant_user_id', $user->id);
        $request->session()->put('tenant_user_name', $user->name);

        return redirect()->route('dashboard')
            ->with('success', "Business '{$tenant->business_name}' created successfully. Welcome!");
    }
}
