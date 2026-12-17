<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DistanceCalculator;
use App\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NearestCourierController extends Controller
{
    public function __invoke(Request $request, DistanceCalculator $distanceCalculator): JsonResponse
    {
        $coordinates = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required' => 'Укажите широту доставки.',
            'latitude.numeric' => 'Широта должна быть числом.',
            'latitude.between' => 'Широта должна быть от -90 до 90.',
            'longitude.required' => 'Укажите долготу доставки.',
            'longitude.numeric' => 'Долгота должна быть числом.',
            'longitude.between' => 'Долгота должна быть от -180 до 180.',
        ]);

        $couriers = User::query()
            ->where('role', UserRole::Courier)
            ->whereHas('courierProfile', function ($query): void {
                $query->where('is_online', true)
                    ->whereNotNull('last_latitude')
                    ->whereNotNull('last_longitude');
            })
            ->with('courierProfile')
            ->get()
            ->map(function (User $courier) use ($coordinates, $distanceCalculator): array {
                $profile = $courier->courierProfile;

                return [
                    'id' => $courier->id,
                    'name' => $courier->name,
                    'latitude' => $profile->last_latitude,
                    'longitude' => $profile->last_longitude,
                    'distance_km' => round($distanceCalculator->inKilometers(
                        (float) $coordinates['latitude'],
                        (float) $coordinates['longitude'],
                        $profile->last_latitude,
                        $profile->last_longitude,
                    ), 2),
                ];
            })
            ->sortBy([
                ['distance_km', 'asc'],
                ['name', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        return response()->json(['data' => $couriers]);
    }
}
