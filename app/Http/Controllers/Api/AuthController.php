<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        protected TenantService $tenantService,
    ) {}

    /**
     * Register a customer account on the resolved tenant (requires tenant middleware).
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'customer',
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'message' => 'Registered successfully.',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 201);
    }

    /**
     * Authenticate against the resolved tenant database (requires tenant middleware).
     */
    public function login(Request $request): JsonResponse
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
            throw ValidationException::withMessages([
                'identifier' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('mobile')->plainTextToken;
        $tenant = $request->attributes->get('tenant');

        return response()->json([
            'message' => 'Authenticated.',
            'token' => $token,
            'tenant_id' => $tenant->id,
            'trial_ends_at' => $tenant->trial_ends_at?->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    private function resolveTenantUserByIdentifier(string $identifier, Request $request): ?User
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::query()->where('email', $identifier)->first();
        }

        // For business name, find the tenant and switch connection (case insensitive)
        $tenant = Tenant::query()->whereRaw('LOWER(business_name) = LOWER(?)', [$identifier])->first();
        if ($tenant) {
            $this->tenantService->configureTenantConnection($tenant);
            return User::query()->where('role', 'owner')->first();
        }

        return null;
    }
}
