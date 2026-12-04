<?php

namespace App\Services;

/** Equation 5: eps_display <= eps_GPS + v (T + delta). */
class DisplayErrorService
{
    /** Largest possible error (m) of a displayed jeepney position. */
    public static function bound(float $epsGps, float $speedMs, float $ageSeconds): float
    {
        return $epsGps + $speedMs * $ageSeconds;
    }

    /** Longest sync interval T (s) that keeps the error under a target E (m). */
    public static function maxInterval(float $targetE, float $epsGps, float $speedMs, float $delta): float
    {
        return ($targetE - $epsGps) / $speedMs - $delta;
    }

    public static function kmhToMs(float $kmh): float
    {
        return $kmh / 3.6;
    }
}
