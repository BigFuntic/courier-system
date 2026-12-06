<?php

namespace App\Support;

class DistanceCalculator
{
    private const EARTH_RADIUS_KILOMETERS = 6371.0088;

    public function inKilometers(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);

        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude)) * sin($longitudeDelta / 2) ** 2;

        return self::EARTH_RADIUS_KILOMETERS * 2 * atan2(sqrt($haversine), sqrt(1 - $haversine));
    }
}
