<?php

namespace App\Services;

use InvalidArgumentException;

/** Equation 9: SUS = 2.5 * [ sum_odd (x - 1) + sum_even (5 - x) ]. */
class SusService
{
    /** @param int[] $answers ten ratings, 1..5, items 1..10 in order */
    public static function score(array $answers): float
    {
        $answers = array_values($answers);
        if (count($answers) !== 10) {
            throw new InvalidArgumentException('SUS needs exactly 10 answers.');
        }
        $sum = 0;
        foreach ($answers as $i => $x) {
            $x = (int) $x;
            if ($x < 1 || $x > 5) {
                throw new InvalidArgumentException('SUS answers must be between 1 and 5.');
            }
            $item = $i + 1;
            $sum += ($item % 2 === 1) ? ($x - 1) : (5 - $x);
        }
        return $sum * 2.5;
    }

    /** Compared with the benchmark at one decimal (as displayed): above = above average, equal = average. */
    public static function label(float $mean, float $benchmark): string
    {
        $m = round($mean, 1);
        return $m > $benchmark ? 'above' : ($m == round($benchmark, 1) ? 'at' : 'below');
    }

    /** @param float[] $scores */
    public static function mean(array $scores): ?float
    {
        return $scores ? array_sum($scores) / count($scores) : null;
    }
}
