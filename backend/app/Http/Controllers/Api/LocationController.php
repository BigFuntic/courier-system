<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LocationRequest;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function update(LocationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $profile = $request->user()->courierProfile()->updateOrCreate([], [
            'is_online' => true,
            'last_latitude' => $data['latitude'],
            'last_longitude' => $data['longitude'],
            'last_location_at' => now(),
        ]);

        return response()->json([
            'location' => [
                'latitude' => $profile->last_latitude,
                'longitude' => $profile->last_longitude,
                'updated_at' => $profile->last_location_at->toISOString(),
            ],
        ]);
    }
}
