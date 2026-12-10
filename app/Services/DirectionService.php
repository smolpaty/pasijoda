<?php

namespace App\Services;

/**
 * Which route line (direction) a jeepney is travelling on (PLAN 5.2).
 * The two lines often share the same road, so one GPS point can match both. Then the
 * line on which the position s is increasing wins; while stopped or at the first
 * readings the last known line is kept ("unknown" if there is none).
 */
class DirectionService
{
    /**
     * @param array<int, array{s: float}> $current candidates for the latest fix, keyed by line
     * @param array<int, array{t: float, c: array<int, float>}> $history oldest to newest, ending with the latest fix
     *        (t = seconds, c = position s on each line the fix matched)
     * @return int|null the line, or null when it cannot be told
     */
    public static function decide(array $current, array $history, ?int $lastLine, float $minMoveM): ?int
    {
        if (!$current) {
            return null;
        }
        $lines = array_keys($current);
        if (count($lines) === 1) {
            return $lines[0]; // only one road matches: no doubt
        }

        $increasing = [];
        foreach ($lines as $line) {
            $first = null;
            $last = null;
            foreach ($history as $h) {
                if (isset($h['c'][$line])) {
                    $first ??= $h['c'][$line];
                    $last = $h['c'][$line];
                }
            }
            if ($first !== null && ($last - $first) >= $minMoveM) {
                $increasing[] = $line;
            }
        }
        if (count($increasing) === 1) {
            return $increasing[0];
        }
        if ($lastLine !== null && in_array($lastLine, $lines, true)) {
            return $lastLine;
        }
        return null;
    }
}
