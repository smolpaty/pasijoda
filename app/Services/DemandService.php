<?php

namespace App\Services;

/**
 * Equation 6: N_ahead(j) = |{ w in W_active : s(w) >= s(j) }|.
 * Each active waiting indication is one waiting passenger (no grouping).
 */
class DemandService
{
    /**
     * @param array<int, array{s: float|int}> $indications active indications with route position s
     * @return array<int, array{s: float|int}> those ahead of (or at) the jeepney, nearest first
     */
    public static function ahead(array $indications, float $sJeepney, float $lookaheadM = 0.0): array
    {
        $out = array_values(array_filter($indications, function ($w) use ($sJeepney, $lookaheadM) {
            if ($w['s'] < $sJeepney) {
                return false;
            }
            return $lookaheadM <= 0 || ($w['s'] - $sJeepney) <= $lookaheadM;
        }));
        usort($out, fn ($a, $b) => $a['s'] <=> $b['s']);
        return $out;
    }

    public static function nAhead(array $indications, float $sJeepney, float $lookaheadM = 0.0): int
    {
        return count(self::ahead($indications, $sJeepney, $lookaheadM));
    }

    /** w*: the nearest active waiting passenger ahead, or null. */
    public static function nearestAhead(array $indications, float $sJeepney, float $lookaheadM = 0.0): ?array
    {
        return self::ahead($indications, $sJeepney, $lookaheadM)[0] ?? null;
    }
}
