<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusinessRegistrationController extends Controller
{
    public function __construct(
        protected TenantService $tenantService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'metadata' => ['nullable', 'array'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'owner_password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        try {
            $result = $this->tenantService->onboardRegisteredBusiness($validated);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 503);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Onboarding failed. Please try again later.',
            ], 500);
        }

        $tenant = $result['tenant'];
        $globalBusiness = $result['global_business'];

        return response()->json([
            'message' => 'Business registered successfully.',
            'tenant_id' => $tenant->id,
            'subdomain' => $tenant->subdomain,
            'domain' => $tenant->domain,
            'trial_ends_at' => $tenant->trial_ends_at?->toIso8601String(),
            'global_business_id' => $globalBusiness->id,
            'token' => $result['token'],
            'user' => [
                'id' => $result['user']->id,
                'name' => $result['user']->name,
                'email' => $result['user']->email,
                'role' => $result['user']->role,
            ],
        ], 201);
    }
}
