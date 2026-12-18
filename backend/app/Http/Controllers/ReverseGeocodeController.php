<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ReverseGeocodeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $coordinates = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required' => 'Укажите широту.',
            'latitude.numeric' => 'Широта должна быть числом.',
            'latitude.between' => 'Широта должна быть от -90 до 90.',
            'longitude.required' => 'Укажите долготу.',
            'longitude.numeric' => 'Долгота должна быть числом.',
            'longitude.between' => 'Долгота должна быть от -180 до 180.',
        ]);

        try {
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->acceptJson()
                ->withUserAgent('MetkaCourierPractice/1.0 (educational project)')
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $coordinates['latitude'],
                    'lon' => $coordinates['longitude'],
                    'zoom' => 18,
                    'addressdetails' => 1,
                    'accept-language' => 'ru',
                ]);
        } catch (ConnectionException) {
            return $this->geocodingUnavailable();
        }

        if (! $response->successful()) {
            return $this->geocodingUnavailable();
        }

        $address = $response->json('display_name');

        if (! is_string($address) || blank($address)) {
            return response()->json([
                'message' => 'Для этой точки адрес не найден. Введите его вручную.',
            ], 404);
        }

        return response()->json(['address' => $address]);
    }

    private function geocodingUnavailable(): JsonResponse
    {
        return response()->json([
            'message' => 'Сервис адресов временно недоступен. Введите адрес вручную.',
        ], 502);
    }
}
