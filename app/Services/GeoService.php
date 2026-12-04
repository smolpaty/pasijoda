<?php

namespace App\Services;

/**
 * Equations 1 and 2: haversine great-circle distance (Sinnott, 1984).
 */
class GeoService
{
    public const EARTH_RADIUS_M = 6371000.0;

    /** Distance in meters between two latitude/longitude points (degrees). */
    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $dPhi = $phi2 - $phi1;
        $dLam = deg2rad($lng2 - $lng1);

        $a = sin($dPhi / 2) ** 2
            + cos($phi1) * cos($phi2) * sin($dLam / 2) ** 2;       // equation 1

        return 2 * self::EARTH_RADIUS_M * asin(sqrt(min(1.0, $a))); // equation 2
    }
}
