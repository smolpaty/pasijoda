<?php

namespace App\Services;

use App\Exceptions\OffRouteException;
//12102026 start pat (route lines)
use App\Models\RoutePoint;
//12102026 end pat
use App\Models\Setting;
use App\Models\StopLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WaitingIndication;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Application logic that ties the equations to the database.
 */
class PickupService
{
//12102026 start pat (route lines)
    /** @var array<int, RouteService>|null */
    private ?array $routes = null;

    /** @return array<int, RouteService> loaded lines, keyed by line number */
    public function routes(): array
    {
        return $this->routes ??= RoutePoint::orderBy('line')->orderBy('seq')->get(['line', 'lat', 'lng'])
            ->groupBy('line')->map(fn ($pts) => new RouteService($pts->toArray()))->all();
    }

    public function forgetRoute(): void
    {
        $this->routes = null;
    }
//12102026 end pat

    public function tau(): float
    {
        return Setting::val('tau_m');
    }

    // ------------------------------------------------------------------
    // Passenger side: waiting indication
    // ------------------------------------------------------------------

    private function ownerQuery(?User $user, ?string $guest, bool $windowed = true)
    {
        $q = $windowed ? WaitingIndication::active() : WaitingIndication::open();
        return $user ? $q->where('user_id', $user->id) : $q->where('guest_token', $guest);
    }

//12102026 start pat (lines, new spot)
    /**
     * Create or refresh the passenger's single active waiting indication.
     * A new spot farther than new_spot_m replaces the pin only when $move is true.
     *
     * @throws OffRouteException
     */
    public function setWaiting(?User $user, ?string $guest, float $lat, float $lng, ?float $acc, ?string $clientTime,
        ?int $line = null, bool $move = false): WaitingIndication
    {
        $ind = $this->ownerQuery($user, $guest, false)->first() ?? new WaitingIndication();
        $live = $ind->exists && $this->ownerQuery($user, $guest)->exists();
        $line ??= $live ? $ind->line : null;

        if ($live && $line === $ind->line) {
            $shift = GeoService::haversine($ind->lat, $ind->lng, $lat, $lng);
            if ($shift <= Setting::val('new_spot_m') || !$move) {
                $ind->fill(['last_seen_at' => now()])->save();
                $ind->needsMove = $shift > Setting::val('new_spot_m');
                return $ind;
            }
        }

        $matches = LineService::matches($this->routes(), $lat, $lng, $this->tau());
        if ($line === null && count($matches) === 1) {
            $line = array_key_first($matches);
        }
        if (!$matches || ($line !== null && !isset($matches[$line]))) {
            throw new OffRouteException('Your position is not on the route for that direction.');
        }
        if ($line === null) {
            throw new OffRouteException('Choose your direction first.');
        }

        $ind->fill([
            'user_id' => $user?->id,
            'guest_token' => $user ? null : $guest,
            'lat' => $lat,
            'lng' => $lng,
            'accuracy_m' => $acc,
            'route_pos_m' => $matches[$line]['s'],
            'line' => $line,
            'off_route_m' => $matches[$line]['delta'],
            'status' => WaitingIndication::ACTIVE,
            'client_time' => $clientTime ? Carbon::parse($clientTime) : null,
            'last_seen_at' => now(),
            'closed_at' => null,
            'closed_reason' => null,
        ])->save();

        return $ind;
    }
//12102026 end pat

    public function cancelWaiting(?User $user, ?string $guest): bool
    {
        return $this->ownerQuery($user, $guest, false)->update([
            'status' => WaitingIndication::CANCELLED, 'closed_at' => now(), 'closed_reason' => 'cancelled',
        ]) > 0;
    }

    public function myIndication(?User $user, ?string $guest): ?WaitingIndication
    {
        return $this->ownerQuery($user, $guest)->first();
    }

//12102026 start pat (lines)
    /** What a waiting passenger sees: jeepney distance display (equations 3, 4, 5). */
    public function passengerState(?User $user, ?string $guest, ?float $lat, ?float $lng, ?int $line = null): array
    {
        $routes = $this->routes();
        $mine = $this->myIndication($user, $guest);
        $matches = ($lat !== null && $lng !== null) ? LineService::matches($routes, $lat, $lng, $this->tau()) : [];
        $suggested = count($matches) === 1 ? array_key_first($matches) : null;
        $line = $mine?->line ?? $line ?? $suggested;

        $reference = null;
        if ($mine) {
            $reference = ['s' => $mine->route_pos_m, 'source' => 'waiting'];
        } elseif ($lat !== null && $lng !== null && $routes) {
            if (!$matches || ($line !== null && !isset($matches[$line]))) {
                $reference = ['s' => null, 'source' => 'off_route'];
            } else {
                $reference = $line !== null ? ['s' => $matches[$line]['s'], 'source' => 'current'] : ['s' => null, 'source' => 'choose'];
            }
        }
//12102026 end pat

        $speed = DisplayErrorService::kmhToMs(Setting::val('assumed_speed_kmh'));
        $stale = Setting::val('stale_after_s');
        $vehicles = [];

        foreach (Vehicle::whereNotNull('route_pos_m')->whereNotNull('position_at')->get() as $v) {
            $age = max(0, now()->diffInSeconds($v->position_at));
            if ($age > 900) {
                continue; // not reporting any more
            }
//12102026 start pat (same line)
            $other = $line !== null && $v->line !== $line;
            $d = (!$other && $reference && $reference['s'] !== null)
                ? RouteService::distanceAhead($v->route_pos_m, $reference['s'])   // equation 4
                : null;
//12102026 end pat
            $vehicles[] = [
                'id' => $v->id,
                'plate' => $v->plate,
                'lat' => $v->lat,
                'lng' => $v->lng,
                'route_pos_m' => $v->route_pos_m,
                'distance_m' => $d,
//12102026 start pat (same line)
                'passed' => !$other && $reference && $reference['s'] !== null && $d === null,
                'other_direction' => $other,
//12102026 end pat
                'age_s' => $age,
                'error_bound_m' => round(DisplayErrorService::bound($v->accuracy_m ?? 5, $speed, $age), 1), // equation 5
                'stale' => $age > $stale,
                'full' => $v->remaining() < 1,
            ];
        }
        usort($vehicles, fn ($a, $b) => ($a['distance_m'] ?? INF) <=> ($b['distance_m'] ?? INF));

        return [
//12102026 start pat (lines)
            'route_loaded' => (bool) $routes,
            'suggested_line' => $suggested,
            'new_spot_m' => Setting::val('new_spot_m'),
//12102026 end pat
            'waiting' => $mine ? [
                'id' => $mine->id, 'lat' => $mine->lat, 'lng' => $mine->lng,
                'route_pos_m' => $mine->route_pos_m, 'line' => $mine->line, 'since' => $mine->created_at?->toIso8601String(),
            ] : null,
            'reference' => $reference,
            'vehicles' => $vehicles,
            'sync_interval_s' => (int) Setting::val('sync_interval_s'),
            'server_time' => now()->toIso8601String(),
        ];
    }

    // ------------------------------------------------------------------
    // Driver side
    // ------------------------------------------------------------------

//12102026 start pat (direction)
    public function updateVehiclePosition(Vehicle $v, float $lat, float $lng, ?float $acc): array
    {
        $moved = $v->anchor_lat === null
            || GeoService::haversine($v->anchor_lat, $v->anchor_lng, $lat, $lng) >= Setting::val('direction_min_move_m');
        $from = ($moved && $v->anchor_lat !== null) ? [$v->anchor_lat, $v->anchor_lng] : null;

        $line = LineService::forVehicle($this->routes(), $lat, $lng, $this->tau(), $from, $v->line);
        $match = $line !== null ? $this->routes()[$line]->position($lat, $lng) : null;

        $v->fill([
            'lat' => $lat, 'lng' => $lng, 'accuracy_m' => $acc,
            'route_pos_m' => $match['s'] ?? null,   // null = off the route
            'line' => $line ?? $v->line,
            'position_at' => now(),
        ] + ($moved ? ['anchor_lat' => $lat, 'anchor_lng' => $lng] : []))->save();

        return ['on_route' => (bool) $match, 'route_pos_m' => $match['s'] ?? null, 'line' => $v->line];
    }

    /** Active indications on one line as plain arrays (s = route position). */
    public function activeIndications(?int $line): array
    {
        return WaitingIndication::active()->where('line', $line ?? 0)->get()->map(fn ($w) => [
            'id' => $w->id, 's' => $w->route_pos_m, 'lat' => $w->lat, 'lng' => $w->lng,
        ])->all();
    }
//12102026 end pat

    /** What the driver sees: passenger-demand view + stop recommendation (equations 4, 6, 7). */
    public function driverState(Vehicle $v): array
    {
        $all = $this->activeIndications($v->line);
        $lookahead = Setting::val('lookahead_m');
        $sJ = $v->route_pos_m;
        $age = $v->position_at ? now()->diffInSeconds($v->position_at) : null;

        $waiting = [];
        foreach ($all as $w) {
            $d = $sJ !== null ? RouteService::distanceAhead($sJ, $w['s']) : null;
            $waiting[] = ['id' => $w['id'], 'lat' => $w['lat'], 'lng' => $w['lng'], 'route_pos_m' => $w['s'],
                'ahead' => $d !== null, 'distance_m' => $d !== null ? round($d, 1) : null];
        }

//12102026 start pat (list order)
        // Ahead first, nearest first along the line.
        usort($waiting, fn ($a, $b) => ($a['distance_m'] ?? INF) <=> ($b['distance_m'] ?? INF));
//12102026 end pat

        $rec = null;
        $target = null;
        if ($sJ === null) {
            $rec = ['action' => RecommendationService::CONTINUE, 'reason' => 'no_position', 'c_rem' => $v->remaining(), 'n_ahead' => 0, 'distance_m' => null];
        } else {
            $nAhead = DemandService::nAhead($all, $sJ, $lookahead);                  // equation 6
            $nearest = DemandService::nearestAhead($all, $sJ, $lookahead);
            $dist = $nearest ? $nearest['s'] - $sJ : null;                            // equation 4
            $rec = RecommendationService::decide($nAhead, $v->capacity, $v->on_board, $dist); // equation 7
            $target = ($nearest && $rec['action'] === RecommendationService::STOP)
                ? ['lat' => $nearest['lat'], 'lng' => $nearest['lng'], 'route_pos_m' => $nearest['s']]
                : null;
        }

        $open = StopLog::where('vehicle_id', $v->id)->whereNull('ended_at')->latest('started_at')->first();

        return [
            'vehicle' => [
                'id' => $v->id, 'plate' => $v->plate, 'capacity' => $v->capacity, 'on_board' => $v->on_board,
                'c_rem' => $v->remaining(), 'lat' => $v->lat, 'lng' => $v->lng,
//12102026 start pat (lines)
                'route_pos_m' => $sJ, 'age_s' => $age,
                'line_name' => config('pickup.line_names.' . $v->line),
//12102026 end pat
            ],
            'waiting' => $waiting,
            'n_route' => count($all),                                  // waiting passengers along the route
            'n_ahead' => $rec['n_ahead'],                              // waiting passengers ahead (equation 6)
            'recommendation' => $rec,
            'target' => $target,
            'open_stop' => $open ? ['id' => $open->id, 'started_at' => $open->started_at->toIso8601String(),
                'is_zero_demand' => $open->is_zero_demand] : null,
            'sync_interval_s' => (int) Setting::val('sync_interval_s'),
            'server_time' => now()->toIso8601String(),
        ];
    }

    public function setOnBoard(Vehicle $v, int $count): Vehicle
    {
//12102026 start pat (boarding events)
        $old = $v->on_board;
        $v->on_board = max(0, min($v->capacity, $count));
        $v->save();
        if ($v->on_board !== $old) {
            DB::table('onboard_events')->insert(['vehicle_id' => $v->id, 'delta' => $v->on_board - $old, 'created_at' => now()]);
            $last = StopLog::where('vehicle_id', $v->id)->whereNotNull('type')
                ->where('ended_at', '>=', now()->subSeconds((int) Setting::val('manual_add_window_s')))->latest('started_at')->first();
            if ($last) {
                app(StopService::class)->classify($last);
            }
        }
//12102026 end pat
        return $v;
    }

    /**
     * Start logging a pickup stop. A stop with no active indication at the stop
     * position is a zero demand stop (Chapter 1).
     */
    public function startStop(Vehicle $v, ?User $driver): StopLog
    {
        $open = StopLog::where('vehicle_id', $v->id)->whereNull('ended_at')->first();
        if ($open) {
            return $open;
        }
        if ($v->route_pos_m === null || $v->lat === null) {
            throw new OffRouteException('The jeepney position is not on the established route.');
        }

        $near = $this->indicationsNear($v->route_pos_m, $v->line);
        return StopLog::create([
            'vehicle_id' => $v->id,
            'driver_id' => $driver?->id,
            'lat' => $v->lat, 'lng' => $v->lng,
            'route_pos_m' => $v->route_pos_m,
            'active_at_start' => $near->count(),
            'is_zero_demand' => $near->isEmpty(),
            'started_at' => now(),
        ]);
    }

    /** Finish the stop; passengers waiting at the stop are marked picked up. */
    public function endStop(Vehicle $v): ?StopLog
    {
        $stop = StopLog::where('vehicle_id', $v->id)->whereNull('ended_at')->latest('started_at')->first();
        if (!$stop) {
            return null;
        }

        return DB::transaction(function () use ($v, $stop) {
            $near = $this->indicationsNear($v->route_pos_m ?? $stop->route_pos_m, $v->line);
            foreach ($near as $w) {
                $w->update(['status' => WaitingIndication::PICKED_UP, 'vehicle_id' => $v->id,
                    'closed_at' => now(), 'closed_reason' => 'picked_up']);
            }
            $stop->update([
                'ended_at' => now(),
                'duration_s' => max(0, $stop->started_at->diffInSeconds(now())),
                'picked_up_count' => $near->count(),
            ]);
            return $stop;
        });
    }

    private function indicationsNear(float $s, ?int $line)
    {
        // Active now (refreshed within the activity window) and within the distance threshold of the stop.
        $m = Setting::val('distance_threshold_m');
//12102026 start pat (same line)
        return WaitingIndication::active()
            ->where('line', $line ?? 0)
//12102026 end pat
            ->whereBetween('route_pos_m', [$s - $m, $s + $m])
            ->get();
    }

    // ------------------------------------------------------------------
    // Housekeeping
    // ------------------------------------------------------------------

    /** Cleanup only: marks lapsed indications as expired. Reads already ignore them (activity window). */
    public function expireIndications(): int
    {
        $cutoff = now()->subSeconds((int) round(Setting::val('activity_window_min') * 60));
        return WaitingIndication::open()->where('last_seen_at', '<', $cutoff)
            ->update(['status' => WaitingIndication::EXPIRED, 'closed_at' => now(), 'closed_reason' => 'expired']);
    }

    /** Remove finished indications older than the retention period. */
    public function purgeOld(): int
    {
        $days = (int) Setting::val('guest_retention_days');
        return WaitingIndication::where('status', '!=', WaitingIndication::ACTIVE)
            ->where('updated_at', '<', now()->subDays($days))->delete();
    }
}
