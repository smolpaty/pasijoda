<?php

//12102026 start pat (direction)
namespace App\Services;

/** Picks which one-way line a GPS point belongs to. */
class LineService
{
    /**
     * @param array<int, RouteService> $routes keyed by line number
     * @return array<int, array> matches within tau, keyed by line number
     */
    public static function matches(array $routes, float $lat, float $lng, float $tau): array
    {
        return array_filter(array_map(fn (RouteService $r) => $r->position($lat, $lng, $tau), $routes));
    }

    /**
     * Jeepney direction: the line along which the movement from $from goes forward.
     * Without enough movement ($from null) the current line is kept.
     *
     * @param array<int, RouteService> $routes
     * @param array{0: float, 1: float}|null $from earlier position [lat, lng]
     */
    public static function forVehicle(array $routes, float $lat, float $lng, float $tau, ?array $from, ?int $current): ?int
    {
        $now = self::matches($routes, $lat, $lng, $tau);
        if (!$now) {
            return null;
        }
        if ($from) {
            $gain = [];
            foreach ($now as $line => $m) {
                $before = $routes[$line]->position($from[0], $from[1], $tau);
                if ($before && $m['s'] > $before['s']) {
                    $gain[$line] = $m['s'] - $before['s'];
                }
            }
            if ($current !== null && isset($gain[$current])) {
                return $current;
            }
            if ($gain) {
                // The forward gain closest to the real movement.
                $moved = GeoService::haversine($from[0], $from[1], $lat, $lng);
                uasort($gain, fn ($a, $b) => abs($a - $moved) <=> abs($b - $moved));
                return array_key_first($gain);
            }
        }
        if ($current !== null && isset($now[$current])) {
            return $current;
        }
        uasort($now, fn ($a, $b) => $a['delta'] <=> $b['delta']);
        return array_key_first($now);
    }
}
//12102026 end pat
