<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class OrderCourierRouteController extends Controller
{
    public function __invoke(Order $order): JsonResponse
    {
        $order->load('courier.courierProfile');
        $courier = $order->courier;
        $profile = $courier?->courierProfile;

        if (! $courier || ! $profile || $profile->last_latitude === null || $profile->last_longitude === null) {
            return response()->json([
                'message' => 'Геопозиция курьера ещё не передана.',
            ], 409);
        }

        $coordinates = "{$profile->last_longitude},{$profile->last_latitude};{$order->delivery_longitude},{$order->delivery_latitude}";

        try {
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->acceptJson()
                ->get("https://router.project-osrm.org/route/v1/driving/{$coordinates}", [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                ]);
        } catch (ConnectionException) {
            return $this->routingUnavailable();
        }

        $route = $response->json('routes.0');

        if (! $response->successful() || $response->json('code') !== 'Ok' || ! is_array($route)) {
            return $this->routingUnavailable();
        }

        return response()->json([
            'courier' => [
                'name' => $courier->name,
                'latitude' => $profile->last_latitude,
                'longitude' => $profile->last_longitude,
                'is_online' => $profile->is_online,
                'location_updated_at' => $profile->last_location_at?->toISOString(),
            ],
            'route' => [
                'geometry' => $route['geometry'],
                'distance_km' => round($route['distance'] / 1000, 2),
                'duration_minutes' => round($route['duration'] / 60, 1),
            ],
        ]);
    }

    private function routingUnavailable(): JsonResponse
    {
        return response()->json([
            'message' => 'Не удалось построить маршрут. Попробуйте обновить позже.',
        ], 502);
    }
}
