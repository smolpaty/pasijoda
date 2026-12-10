<?php

namespace App\Services;

use App\Models\RoutePoint;
use Illuminate\Support\Facades\Cache;

/**
 * One established route line as an ordered polyline p0..pn. The system keeps two lines,
 * one per direction (PLAN 5.1); each has its own distance coordinate s from its own start.
 * Equation 3: s(x) = L_k + d(p_k, x') - the position of a GPS point along the route.
 */
class RouteService
{
    /** @var array<int, array{lat: float, lng: float}> */
    private array $points;

    /** @var float[] cumulative distance L_i from p0 to p_i (m) */
    private array $cum = [];

    /** @param array<int, array{lat: float|int|string, lng: float|int|string}> $points */
    public function __construct(array $points)
    {
        $this->points = array_values(array_map(
            fn ($p) => ['lat' => (float) $p['lat'], 'lng' => (float) $p['lng']],
            $points
        ));
        $this->buildCumulative();
    }

    /** Both route lines, keyed 1 and 2 (an empty RouteService when a line is not loaded). Cached across requests. */
    public static function allFromDatabase(): array
    {
        $data = Cache::rememberForever('pickup.route_lines', function () {
            $out = [];
            foreach (RoutePoint::orderBy('line')->orderBy('seq')->get(['line', 'lat', 'lng']) as $p) {
                $out[(int) $p->line][] = ['lat' => (float) $p->lat, 'lng' => (float) $p->lng];
            }
            return $out;
        });
        $routes = [1 => new self([]), 2 => new self([])];
        foreach ($data as $line => $pts) {
            $routes[(int) $line] = new self($pts);
        }
        return $routes;
    }

    public static function forgetCache(): void
    {
        Cache::forget('pickup.route_lines');
    }

    /**
     * Split one closed loop (out and back as a single line) at its turnaround: the point
     * farthest from the start. Returns [first half, second half, index of the turnaround].
     * The turnaround point is the last point of the first half and the first of the second.
     *
     * @param array<int, array{lat: float, lng: float}> $points
     */
    public static function splitAtTurnaround(array $points): array
    {
        $points = array_values($points);
        $n = count($points);
        if ($n < 3) {
            throw new \InvalidArgumentException('A loop needs at least three points to split.');
        }
        $best = 0;
        $bestD = -1.0;
        for ($i = 1; $i < $n; $i++) {
            $d = GeoService::haversine($points[0]['lat'], $points[0]['lng'], $points[$i]['lat'], $points[$i]['lng']);
            if ($d > $bestD) {
                $bestD = $d;
                $best = $i;
            }
        }
        if ($best <= 0 || $best >= $n - 1) {
            throw new \InvalidArgumentException('Could not find a turnaround inside the line.');
        }
        return [array_slice($points, 0, $best + 1), array_slice($points, $best), $best];
    }

    /** First and last point (the two terminal ends of this line). */
    public function endpoints(): array
    {
        return $this->isEmpty() ? [] : [$this->points[0], $this->points[count($this->points) - 1]];
    }

    private function buildCumulative(): void
    {
        $this->cum = [];
        $total = 0.0;
        foreach ($this->points as $i => $p) {
            if ($i > 0) {
                $q = $this->points[$i - 1];
                $total += GeoService::haversine($q['lat'], $q['lng'], $p['lat'], $p['lng']);
            }
            $this->cum[$i] = $total;
        }
    }

    public function isEmpty(): bool
    {
        return count($this->points) < 2;
    }

    public function length(): float
    {
        return $this->points ? end($this->cum) : 0.0;
    }

    /** @return array<int, array{lat: float, lng: float}> */
    public function points(): array
    {
        return $this->points;
    }

    /** @return float[] */
    public function cumulative(): array
    {
        return $this->cum;
    }

    /**
     * Match a GPS point to the route.
     *
     * Steps (Chapter 2, Section 2.4.2): find the nearest segment, project the
     * point onto it (x'), compute delta = distance(point, x'); if delta exceeds
     * the tolerance tau the point is off the route; otherwise s = L_k + d(p_k, x').
     *
     * @return array{s: float, delta: float, segment: int, lat: float, lng: float}|null
     */
    public function position(float $lat, float $lng, ?float $tau = null): ?array
    {
        if ($this->isEmpty()) {
            return null;
        }

        $R = GeoService::EARTH_RADIUS_M;
        $mx = $R * cos(deg2rad($lat));   // meters per radian of longitude here
        $best = null;

        for ($i = 0, $n = count($this->points) - 1; $i < $n; $i++) {
            $A = $this->points[$i];
            $B = $this->points[$i + 1];

            // Local planar coordinates (m) with the query point at the origin.
            $ax = deg2rad($A['lng'] - $lng) * $mx;
            $ay = deg2rad($A['lat'] - $lat) * $R;
            $bx = deg2rad($B['lng'] - $lng) * $mx;
            $by = deg2rad($B['lat'] - $lat) * $R;

            $dx = $bx - $ax;
            $dy = $by - $ay;
            $len2 = $dx * $dx + $dy * $dy;
            $t = $len2 > 0 ? max(0.0, min(1.0, (-$ax * $dx - $ay * $dy) / $len2)) : 0.0;

            $px = $ax + $t * $dx;
            $py = $ay + $t * $dy;
            $planar = sqrt($px * $px + $py * $py);

            if ($best === null || $planar < $best['planar']) {
                $best = ['planar' => $planar, 'i' => $i, 't' => $t];
            }
        }

        $A = $this->points[$best['i']];
        $B = $this->points[$best['i'] + 1];
        $xLat = $A['lat'] + $best['t'] * ($B['lat'] - $A['lat']);
        $xLng = $A['lng'] + $best['t'] * ($B['lng'] - $A['lng']);

        $delta = GeoService::haversine($lat, $lng, $xLat, $xLng);
        if ($tau !== null && $delta > $tau) {
            return null; // off the established route
        }

        return [
            's' => $this->cum[$best['i']] + GeoService::haversine($A['lat'], $A['lng'], $xLat, $xLng),
            'delta' => $delta,
            'segment' => $best['i'],
            'lat' => $xLat,
            'lng' => $xLng,
        ];
    }

    /** Equation 4: route distance from the jeepney to a pickup location. Null if behind. */
    public static function distanceAhead(float $sJeepney, float $sPickup): ?float
    {
        return $sPickup >= $sJeepney ? $sPickup - $sJeepney : null;
    }
}
