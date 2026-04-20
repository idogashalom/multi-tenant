<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GlobalBusiness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:1', 'max:200'],
        ]);

        $query = GlobalBusiness::query()->with('tenant');

        if (! empty($validated['q'])) {
            $term = '%'.$validated['q'].'%';
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        $lat = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $lng = isset($validated['lng']) ? (float) $validated['lng'] : null;
        $radiusKm = isset($validated['radius_km']) ? (float) $validated['radius_km'] : 50.0;

        $results = $query->limit(100)->get();

        if ($lat !== null && $lng !== null) {
            $results = $results->filter(function (GlobalBusiness $business) use ($lat, $lng, $radiusKm): bool {
                if ($business->latitude === null || $business->longitude === null) {
                    return false;
                }

                return $this->distanceKm($lat, $lng, (float) $business->latitude, (float) $business->longitude) <= $radiusKm;
            })->values();
        }

        $payload = $results->map(function (GlobalBusiness $business) {
            if ($business->is_registered && $business->tenant) {
                return [
                    'id' => $business->id,
                    'name' => $business->name,
                    'description' => $business->description,
                    'latitude' => $business->latitude,
                    'longitude' => $business->longitude,
                    'address' => $business->address,
                    'phone' => $business->phone,
                    'is_registered' => true,
                    'tenant_id' => $business->tenant_id,
                    'subdomain' => $business->tenant->subdomain,
                    'domain' => $business->tenant->domain,
                    'trial_ends_at' => $business->tenant->trial_ends_at?->toIso8601String(),
                ];
            }

            return [
                'id' => $business->id,
                'name' => $business->name,
                'latitude' => $business->latitude,
                'longitude' => $business->longitude,
                'address' => $business->address,
                'is_registered' => false,
            ];
        });

        return response()->json([
            'data' => $payload,
        ]);
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earth * $c;
    }
}
