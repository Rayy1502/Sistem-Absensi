<?php

namespace App\Services;

class GeofenceValidator
{
    private const EARTH_RADIUS_METERS = 6371000;

    public function isWithinRadius(float $centerLat, float $centerLng, float $targetLat, float $targetLng, int $radiusMeters): bool
    {
        $distance = $this->calculateDistance($centerLat, $centerLng, $targetLat, $targetLng);
        return $distance <= $radiusMeters;
    }

    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * self::EARTH_RADIUS_METERS;
    }
}
