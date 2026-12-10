<?php

namespace App\Services;

/**
 * Equation 6: N_ahead(j) = |{ w in W_active : s(w) >= s(j) }|.
 * Each active waiting indication is one waiting passenger (no grouping).
 * s is measured on the indication's own route line; pass the jeepney's line to count only that line.
 */
class DemandService
{
    /**
     * @param array<int, array{s: float|int}> $indications active indications with route position s
     * @return array<int, array{s: float|int}> those ahead of (or at) the jeepney, nearest first
     */
    public static function ahead(array $indications, float $sJeepney, float $lookaheadM = 0.0, ?int $line = null): array
    {
        $out = array_values(array_filter($indications, function ($w) use ($sJeepney, $lookaheadM, $line) {
            if ($line !== null && ($w['line'] ?? null) !== $line) {
                return false; // only passengers on the jeepney's own route line count (PLAN 5.2)
            }
            if ($w['s'] < $sJeepney) {
                return false;
            }
            return $lookaheadM <= 0 || ($w['s'] - $sJeepney) <= $lookaheadM;
        }));
        usort($out, fn ($a, $b) => $a['s'] <=> $b['s']);
        return $out;
    }

    public static function nAhead(array $indications, float $sJeepney, float $lookaheadM = 0.0, ?int $line = null): int
    {
        return count(self::ahead($indications, $sJeepney, $lookaheadM, $line));
    }

    /** w*: the nearest active waiting passenger ahead, or null. */
    public static function nearestAhead(array $indications, float $sJeepney, float $lookaheadM = 0.0, ?int $line = null): ?array
    {
        return self::ahead($indications, $sJeepney, $lookaheadM, $line)[0] ?? null;
    }
}
