<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GlobalBusiness;
use App\Models\Review;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function __construct(
        protected TenantService $tenantService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');

        $validated = $request->validate([
            'business_id' => [
                'required',
                'integer',
                Rule::exists(GlobalBusiness::class, 'id'),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);

        $globalBusiness = GlobalBusiness::query()->findOrFail($validated['business_id']);

        if (! $globalBusiness->is_registered || (int) $globalBusiness->tenant_id !== (int) $tenant->id) {
            return response()->json([
                'message' => 'Reviews can only be created for businesses on this tenant.',
            ], 422);
        }

        $review = Review::create([
            'global_business_id' => $globalBusiness->id,
            'user_id' => $request->user()?->id,
            'rating' => $validated['rating'],
            'body' => $validated['body'] ?? null,
        ]);

        return response()->json([
            'message' => 'Review created.',
            'review' => [
                'id' => $review->id,
                'global_business_id' => $review->global_business_id,
                'user_id' => $review->user_id,
                'rating' => $review->rating,
                'body' => $review->body,
                'created_at' => $review->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function show(int $businessId): JsonResponse
    {
        $globalBusiness = GlobalBusiness::query()->with('tenant')->find($businessId);

        if (! $globalBusiness) {
            return response()->json(['message' => 'Business not found.'], 404);
        }

        if (! $globalBusiness->is_registered || ! $globalBusiness->tenant) {
            return response()->json([
                'business' => [
                    'id' => $globalBusiness->id,
                    'name' => $globalBusiness->name,
                    'is_registered' => false,
                ],
                'reviews' => [],
            ]);
        }

        $this->tenantService->configureTenantConnection($globalBusiness->tenant);

        $reviews = Review::query()
            ->where('global_business_id', $globalBusiness->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'global_business_id', 'user_id', 'rating', 'body', 'created_at']);

        return response()->json([
            'business' => [
                'id' => $globalBusiness->id,
                'name' => $globalBusiness->name,
                'description' => $globalBusiness->description,
                'latitude' => $globalBusiness->latitude,
                'longitude' => $globalBusiness->longitude,
                'address' => $globalBusiness->address,
                'phone' => $globalBusiness->phone,
                'is_registered' => true,
                'tenant_id' => $globalBusiness->tenant_id,
                'subdomain' => $globalBusiness->tenant->subdomain,
                'domain' => $globalBusiness->tenant->domain,
                'trial_ends_at' => $globalBusiness->tenant->trial_ends_at?->toIso8601String(),
            ],
            'reviews' => $reviews,
        ]);
    }
}
