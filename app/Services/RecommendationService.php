<?php

namespace App\Services;

/**
 * Equation 7: stop recommendation rule.
 *   Stop at w*   if N_ahead >= 1 and c_rem >= 1
 *   Continue     otherwise
 */
class RecommendationService
{
    public const STOP = 'STOP';
    public const CONTINUE = 'CONTINUE';

    /**
     * @return array{action: string, reason: string, c_rem: int, n_ahead: int, distance_m: float|null}
     */
    public static function decide(int $nAhead, int $capacity, int $onBoard, ?float $distanceToNearest = null): array
    {
        $cRem = max(0, $capacity - $onBoard);

        if ($cRem < 1) {
            return self::result(self::CONTINUE, 'full', $cRem, $nAhead, null);
        }
        if ($nAhead < 1) {
            return self::result(self::CONTINUE, 'no_demand', $cRem, $nAhead, null);
        }
        return self::result(self::STOP, 'demand_ahead', $cRem, $nAhead, $distanceToNearest);
    }

    private static function result(string $action, string $reason, int $cRem, int $n, ?float $d): array
    {
        return ['action' => $action, 'reason' => $reason, 'c_rem' => $cRem, 'n_ahead' => $n, 'distance_m' => $d];
    }
}
