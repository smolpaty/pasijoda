<?php

namespace App\Services;

use App\Exceptions\OffRouteException;
use App\Exceptions\PickupException;
use App\Models\OnBoardEvent;
use App\Models\PassengerTrack;
use App\Models\Run;
use App\Models\Setting;
use App\Models\StopLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePosition;
use App\Models\WaitingIndication;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Application logic that ties the equations to the database.
 * Stops and pickup detection live in StopService and DetectionService.
 */
class PickupService
{
    private ?array $routes = null;

    // ------------------------------------------------------------------
    // Routes (two lines, one per direction)
    // ------------------------------------------------------------------

    /** @return array<int, RouteService> keyed by line 1 and 2 */
    public function routes(): array
    {
        return $this->routes ??= RouteService::allFromDatabase();
    }

    public function route(int $line = 1): RouteService
    {
        return $this->routes()[$line] ?? new RouteService([]);
    }

    public function routeLoaded(): bool
    {
        foreach ($this->routes() as $r) {
            if (!$r->isEmpty()) {
                return true;
            }
        }
        return false;
    }

    public function forgetRoute(): void
    {
        $this->routes = null;
        RouteService::forgetCache();
    }

    public function tau(): float
    {
        return Setting::val('tau_m');
    }

    /** Display names of the lines. Default: where the line ends (Bayan is near the map center). Admin can override. */
    public function lineNames(): array
    {
        $names = [];
        $c = config('pickup.map_center');
        foreach ($this->routes() as $line => $r) {
            $default = 'Direction ' . $line;
            if (!$r->isEmpty()) {
                [$a, $b] = $r->endpoints();
                $dStart = GeoService::haversine($a['lat'], $a['lng'], $c[0], $c[1]);
                $dEnd = GeoService::haversine($b['lat'], $b['lng'], $c[0], $c[1]);
                $default = $dEnd < $dStart ? 'Toward Bayan' : 'Toward Paliparan';
            }
            $names[$line] = Setting::str('line' . $line . '_name', $default);
        }
        return $names;
    }

    /** The terminal ends (first and last point of each line). */
    public function terminals(): array
    {
        $out = [];
        foreach ($this->routes() as $r) {
            foreach ($r->endpoints() as $p) {
                $out[] = $p;
            }
        }
        return $out;
    }

    /**
     * Match a GPS point against every route line.
     * @return array<int, array{line: int, s: float, delta: float, segment: int, lat: float, lng: float}> keyed by line
     */
    public function candidates(float $lat, float $lng, ?float $tau = null): array
    {
        $out = [];
        foreach ($this->routes() as $line => $r) {
            $m = $r->position($lat, $lng, $tau ?? $this->tau());
            if ($m) {
                $out[$line] = ['line' => $line] + $m;
            }
        }
        return $out;
    }

    public function stops(): StopService
    {
        return new StopService($this);
    }

    public function detection(): DetectionService
    {
        return new DetectionService($this);
    }

    // ------------------------------------------------------------------
    // Time helpers (client times are kept, but never in the future)
    // ------------------------------------------------------------------

    public static function clampTime(?string $iso): Carbon
    {
        $now = now();
        if (!$iso) {
            return $now;
        }
        try {
            $t = Carbon::parse($iso)->setTimezone(config('app.timezone'));
        } catch (\Throwable $e) {
            return $now;
        }
        if ($t->greaterThan($now)) {
            return $now;
        }
        if ($t->lessThan($now->copy()->subDay())) {
            return $now;
        }
        return $t;
    }

    /** A fix time: epoch milliseconds or an ISO string. */
    public static function fixTime($t): Carbon
    {
        if (is_numeric($t)) {
            $ms = (float) $t;
            $c = Carbon::createFromTimestampMs((int) ($ms > 1e11 ? $ms : $ms * 1000))->setTimezone(config('app.timezone'));
            $now = now();
            return $c->greaterThan($now) ? $now : $c;
        }
        return self::clampTime(is_string($t) ? $t : null);
    }

    // ------------------------------------------------------------------
    // Expiry (checked on every read) and cleanup
    // ------------------------------------------------------------------

    private function windowSeconds(): int
    {
        return max(1, (int) round(Setting::val('activity_window_min') * 60));
    }

    /**
     * Indications with no refresh for the activity window lapse. Called on every read,
     * so the scheduled job is only cleanup (FT-02 / S5 do not need the scheduler).
     * The closing time is last refresh + window, so "active at time t" is exact in the past too.
     */
    public function expireStale(): int
    {
        $win = $this->windowSeconds();
        $n = 0;
        foreach (WaitingIndication::active()->where('last_seen_at', '<', now()->subSeconds($win))->get() as $w) {
            $at = $w->last_seen_at->copy()->addSeconds($win);
            $w->closeAs(WaitingIndication::EXPIRED, 'expired', $at->greaterThan(now()) ? now() : $at);
            $n++;
        }
        $this->maybePurge();
        return $n;
    }

    private function maybePurge(): void
    {
        try {
            if (Cache::add('pickup.purge.lock', 1, 600)) {
                $this->purgeOld();
            }
        } catch (\Throwable $e) {
            // cleanup is best effort
        }
    }

    /** Retention: old finished indications, passenger tracks after the pickup is decided, old GPS trail. */
    public function purgeOld(): int
    {
        $n = WaitingIndication::where('status', '!=', WaitingIndication::ACTIVE)
            ->where('updated_at', '<', now()->subDays((int) Setting::val('guest_retention_days')))->delete();

        $cut = now()->subMinutes((int) Setting::val('track_retention_min'));
        $n += PassengerTrack::whereIn('indication_id', function ($q) use ($cut) {
            $q->select('id')->from('waiting_indications')->where('status', '!=', 'active')->where('closed_at', '<', $cut);
        })->delete();

        $n += VehiclePosition::where('recorded_at', '<', now()->subDays((int) Setting::val('position_retention_days')))->delete();
        return $n;
    }

    /** Alias kept for the scheduled command. */
    public function expireIndications(): int
    {
        return $this->expireStale();
    }

    // ------------------------------------------------------------------
    // Passenger side: waiting indication
    // ------------------------------------------------------------------

    private function ownerQuery(?User $user, ?string $guest)
    {
        $q = WaitingIndication::active();
        return $user ? $q->where('user_id', $user->id) : $q->where('guest_token', $guest);
    }

    private function addTrack(WaitingIndication $w, float $lat, float $lng, ?float $acc, Carbon $at): void
    {
        $m = $this->route((int) $w->line)->position($lat, $lng);
        PassengerTrack::create([
            'indication_id' => $w->id, 'lat' => $lat, 'lng' => $lng, 'accuracy_m' => $acc,
            'route_pos_m' => $m['s'] ?? null, 'recorded_at' => $at,
        ]);
    }

    /**
     * The passenger presses "waiting" (create, or move the pin after a confirmation).
     * One passenger = one active indication. Each press is its own pickup location (Decided, Q1).
     *
     * @throws OffRouteException|PickupException
     */
    public function setWaiting(?User $user, ?string $guest, float $lat, float $lng, ?float $acc, ?string $clientTime,
                               ?int $line = null, bool $confirmMove = false): WaitingIndication
    {
        $this->expireStale();

        $maxAcc = Setting::val('gps_max_accuracy_m');
        if ($acc !== null && $maxAcc > 0 && $acc > $maxAcc) {
            throw new PickupException('Your GPS signal is weak (about ' . round($acc) . ' m). Move to an open area and try again.', 'weak_gps');
        }

        $cands = $this->candidates($lat, $lng);
        if (!$cands) {
            throw new OffRouteException('Your position is not on the established route.');
        }
        if ($line !== null) {
            if (!isset($cands[$line])) {
                throw new OffRouteException('Your position is not on the route for that direction.');
            }
            $m = $cands[$line];
        } else {
            uasort($cands, fn ($a, $b) => $a['delta'] <=> $b['delta']);
            $m = reset($cands);
        }

        $now = now();
        $existing = $this->ownerQuery($user, $guest)->first();
        if ($existing) {
            $moved = GeoService::haversine($existing->lat, $existing->lng, $lat, $lng);
            if ((int) $existing->line === (int) $m['line'] && $moved < Setting::val('new_spot_m')) {
                // GPS drift: ignored silently, the pin stays where it is.
                $existing->forceFill(['last_seen_at' => $now, 'accuracy_m' => $acc])->save();
                $this->addTrack($existing, $lat, $lng, $acc, $now);
                return $existing;
            }
            if (!$confirmMove) {
                throw new PickupException('You already have a waiting pin ' . round($moved) . ' m away. Move it here?', 'confirm_move', 409,
                    ['distance_m' => round($moved)]);
            }
        }

        $row = [
            'user_id' => $user?->id,
            'guest_token' => $user ? null : $guest,
            'lat' => $lat, 'lng' => $lng, 'accuracy_m' => $acc,
            'route_pos_m' => $m['s'], 'off_route_m' => $m['delta'], 'line' => $m['line'],
            'status' => WaitingIndication::ACTIVE,
            'client_time' => $clientTime ? self::clampTime($clientTime) : null,
            'last_seen_at' => $now,
            'active_owner' => WaitingIndication::ownerKey($user?->id, $guest),
        ];

        try {
            return DB::transaction(function () use ($existing, $now, $row, $lat, $lng, $acc) {
                if ($existing) {
                    $existing->closeAs(WaitingIndication::CANCELLED, 'replaced', $now);
                }
                $w = WaitingIndication::create($row);
                $this->addTrack($w, $lat, $lng, $acc, $now);
                return $w;
            });
        } catch (QueryException $e) {
            // Two presses at once: the unique active_owner key keeps a single indication.
            $again = $this->ownerQuery($user, $guest)->first();
            if ($again) {
                return $again;
            }
            throw $e;
        }
    }

    /**
     * The waiting passenger's phone reports its positions (about every T) while the indication is active.
     * Refreshes the activity window, stores the track and runs pickup detection.
     *
     * @param array<int, array{lat: float, lng: float, accuracy?: float|null, t?: mixed}> $fixes
     * @return array{active: bool, closed: ?array}
     */
    public function heartbeat(?User $user, ?string $guest, array $fixes): array
    {
        $this->expireStale();
        $w = $this->ownerQuery($user, $guest)->first();
        if (!$w) {
            return ['active' => false, 'closed' => $this->lastClosed($user, $guest)];
        }

        $maxAcc = Setting::val('gps_max_accuracy_m');
        $lastT = null;
        $items = [];
        foreach ($fixes as $f) {
            $items[] = ['lat' => (float) $f['lat'], 'lng' => (float) $f['lng'],
                'acc' => isset($f['accuracy']) ? (float) $f['accuracy'] : null, 't' => self::fixTime($f['t'] ?? null)];
        }
        usort($items, fn ($a, $b) => $a['t']->getTimestamp() <=> $b['t']->getTimestamp());
        foreach ($items as $it) {
            if ($it['acc'] !== null && $maxAcc > 0 && $it['acc'] > $maxAcc) {
                continue; // poor fix: ignored for decisions
            }
            if ($it['t']->lessThan($w->created_at)) {
                continue;
            }
            $this->addTrack($w, $it['lat'], $it['lng'], $it['acc'], $it['t']);
            $lastT = $it['t'];
        }

        $seen = $lastT ?? now();
        if ($w->last_seen_at === null || $seen->greaterThan($w->last_seen_at)) {
            $w->forceFill(['last_seen_at' => $seen])->save();
        }

        $this->detection()->evaluatePassenger($w->fresh());

        $w = $w->fresh();
        return ['active' => $w->status === WaitingIndication::ACTIVE, 'closed' => $w->status === WaitingIndication::ACTIVE ? null : $this->closedInfo($w)];
    }

    private function closedInfo(WaitingIndication $w): ?array
    {
        if (!in_array($w->closed_reason, ['boarded', 'left', 'expired'], true)) {
            return null;
        }
        return ['id' => $w->id, 'reason' => $w->closed_reason, 'confidence' => $w->closed_confidence, 'at' => $w->closed_at?->toIso8601String()];
    }

    private function lastClosed(?User $user, ?string $guest): ?array
    {
        $q = WaitingIndication::where('status', '!=', WaitingIndication::ACTIVE)->where('closed_at', '>=', now()->subMinutes(15));
        $q = $user ? $q->where('user_id', $user->id) : $q->where('guest_token', $guest);
        $w = $q->latest('closed_at')->first();
        return $w ? $this->closedInfo($w) : null;
    }

    public function cancelWaiting(?User $user, ?string $guest): bool
    {
        $w = $this->ownerQuery($user, $guest)->first();
        if (!$w) {
            return false;
        }
        $w->closeAs(WaitingIndication::CANCELLED, 'cancelled', now());
        return true;
    }

    /** "I was picked up" (a backup signal) or the answer "Yes" to "Did you board?". */
    public function passengerPickedUp(?User $user, ?string $guest): array
    {
        $this->expireStale();
        $w = $this->ownerQuery($user, $guest)->first();
        if (!$w) {
            return ['ok' => false, 'closed' => $this->lastClosed($user, $guest)];
        }
        $this->detection()->buttonPickedUp($w);
        $w = $w->fresh();
        return ['ok' => true, 'closed' => $this->closedInfo($w)];
    }

    /** "No, I am still waiting": do not ask again for a while. */
    public function dismissBoardPrompt(?User $user, ?string $guest): void
    {
        $w = $this->ownerQuery($user, $guest)->first();
        $w?->forceFill(['prompted_at' => now()])->save();
    }

    public function myIndication(?User $user, ?string $guest): ?WaitingIndication
    {
        return $this->ownerQuery($user, $guest)->first();
    }

    /** What a waiting passenger sees: jeepney distance display (equations 3, 4, 5). */
    public function passengerState(?User $user, ?string $guest, ?float $lat, ?float $lng, ?int $chosenLine = null): array
    {
        $this->expireStale();
        $mine = $this->myIndication($user, $guest);
        $names = $this->lineNames();

        // The system suggests a direction; the passenger's choice wins (PLAN 5.2).
        $suggest = null;
        $cands = [];
        if ($lat !== null && $lng !== null) {
            $cands = $this->candidates($lat, $lng);
            if ($cands) {
                $sorted = $cands;
                uasort($sorted, fn ($a, $b) => $a['delta'] <=> $b['delta']);
                $suggest = array_key_first($sorted);
            }
        }

        $reference = null;
        if ($mine) {
            $reference = ['s' => $mine->route_pos_m, 'source' => 'waiting', 'line' => (int) $mine->line];
        } elseif ($lat !== null && $lng !== null && $this->routeLoaded()) {
            $line = $chosenLine !== null && isset($cands[$chosenLine]) ? $chosenLine : ($chosenLine === null ? $suggest : null);
            $reference = $line !== null
                ? ['s' => $cands[$line]['s'], 'source' => 'current', 'line' => $line]
                : ['s' => null, 'source' => 'off_route', 'line' => null];
        }

        $speed = DisplayErrorService::kmhToMs(Setting::val('assumed_speed_kmh'));
        $stale = Setting::val('stale_after_s');
        $vehicles = [];

        foreach (Vehicle::whereNotNull('position_at')->get() as $v) {
            $age = max(0, now()->diffInSeconds($v->position_at));
            if ($age > 900) {
                continue; // not reporting any more
            }
            $known = $v->on_route && $v->line !== null && $v->route_pos_m !== null;
            $same = $known && $reference && $reference['s'] !== null && (int) $v->line === (int) $reference['line'];
            $d = $same ? RouteService::distanceAhead($v->route_pos_m, $reference['s']) : null;   // equation 4
            $vehicles[] = [
                'id' => $v->id, 'plate' => $v->plate, 'lat' => $v->lat, 'lng' => $v->lng,
                'route_pos_m' => $v->route_pos_m,
                'line' => $v->line,
                'direction_known' => $known,
                'same_direction' => $same,
                'distance_m' => $d,
                'passed' => $same && $d === null,
                'age_s' => $age,
                'error_bound_m' => round(DisplayErrorService::bound($v->accuracy_m ?? 5, $speed, $age), 1), // equation 5
                'stale' => $age > $stale,
                'full' => $v->remaining() < 1,
            ];
        }
        usort($vehicles, fn ($a, $b) => ($a['distance_m'] ?? INF) <=> ($b['distance_m'] ?? INF));

        $closed = $mine ? null : $this->lastClosed($user, $guest);

        return [
            'route_loaded' => $this->routeLoaded(),
            'lines' => $names,
            'suggest_line' => $suggest,
            'waiting' => $mine ? [
                'id' => $mine->id, 'lat' => $mine->lat, 'lng' => $mine->lng, 'line' => (int) $mine->line,
                'route_pos_m' => $mine->route_pos_m, 'since' => $mine->created_at?->toIso8601String(),
            ] : null,
            'ask_board' => $mine ? $this->detection()->askBoard($mine) : false,
            'closed' => $closed,
            'reference' => $reference,
            'vehicles' => $vehicles,
            'sync_interval_s' => (int) Setting::val('sync_interval_s'),
            'max_accuracy_m' => (int) Setting::val('gps_max_accuracy_m'),
            'server_time' => now()->toIso8601String(),
        ];
    }

    // ------------------------------------------------------------------
    // Driver side
    // ------------------------------------------------------------------

    /**
     * Jeepney positions (a batch of GPS fixes). Every fix is kept in the history; the vehicle row
     * takes the latest good fix, with the route line decided from GPS movement (PLAN 5.2).
     *
     * @param array<int, array{lat: float, lng: float, accuracy?: float|null, speed?: float|null, t?: mixed}> $fixes
     */
    public function updateVehiclePosition(Vehicle $v, array $fixes): array
    {
        if (!$fixes) {
            return ['on_route' => (bool) $v->on_route, 'route_pos_m' => $v->route_pos_m, 'line' => $v->line, 'direction_known' => $v->line !== null];
        }
        $norm = [];
        foreach ($fixes as $f) {
            $norm[] = [
                'lat' => (float) $f['lat'], 'lng' => (float) $f['lng'],
                'acc' => isset($f['accuracy']) ? (float) $f['accuracy'] : null,
                'speed' => isset($f['speed']) ? (float) $f['speed'] : null,
                't' => self::fixTime($f['t'] ?? null),
            ];
        }
        usort($norm, fn ($a, $b) => $a['t']->getTimestamp() <=> $b['t']->getTimestamp());

        $maxAcc = Setting::val('gps_max_accuracy_m');
        $window = (int) Setting::val('direction_window_s');
        $minMove = Setting::val('direction_min_move_m');
        $run = Run::activeFor($v->id);

        // Recent history for the direction decision (sampled to keep it light).
        $first = $norm[0]['t'];
        $past = VehiclePosition::where('vehicle_id', $v->id)
            ->where('recorded_at', '>=', $first->copy()->subSeconds($window))->where('recorded_at', '<', $first)
            ->orderBy('recorded_at')->get()->values();
        $step = max(1, (int) ceil($past->count() / 12));
        $history = [];
        foreach ($past as $i => $p) {
            if ($i % $step === 0) {
                $history[] = ['t' => $p->recorded_at->getTimestamp(), 'c' => self::sMap($this->candidates($p->lat, $p->lng))];
            }
        }

        $lastLine = $v->line;
        $last = null;
        foreach ($norm as $f) {
            $good = $f['acc'] === null || $maxAcc <= 0 || $f['acc'] <= $maxAcc;
            $line = null;
            $s = null;
            $on = false;
            if ($good) {
                $cands = $this->candidates($f['lat'], $f['lng']);
                $ts = $f['t']->getTimestamp();
                $history[] = ['t' => $ts, 'c' => self::sMap($cands)];
                $history = array_values(array_filter($history, fn ($h) => $h['t'] >= $ts - $window));
                if ($cands) {
                    $on = true;
                    $line = DirectionService::decide($cands, $history, $lastLine, $minMove);
                    if ($line !== null) {
                        $lastLine = $line;
                        $s = $cands[$line]['s'];
                    }
                }
                $last = $f + ['line' => $line, 's' => $s, 'on' => $on];
            }
            VehiclePosition::create([
                'vehicle_id' => $v->id, 'lat' => $f['lat'], 'lng' => $f['lng'], 'accuracy_m' => $f['acc'],
                'speed_ms' => $f['speed'], 'line' => $line, 'route_pos_m' => $s, 'run_id' => $run?->id, 'recorded_at' => $f['t'],
            ]);
        }

        if ($last && ($v->position_at === null || $last['t']->greaterThanOrEqualTo($v->position_at))) {
            $v->forceFill([
                'lat' => $last['lat'], 'lng' => $last['lng'], 'accuracy_m' => $last['acc'],
                'route_pos_m' => $last['s'], 'on_route' => $last['on'],
                'line' => $last['on'] ? $last['line'] : $v->line,   // off the route: remember the last line
                'position_at' => $last['t'],
            ])->save();
        }

        $v->refresh();
        return ['on_route' => (bool) $v->on_route, 'route_pos_m' => $v->route_pos_m, 'line' => $v->line, 'direction_known' => $v->line !== null && $v->on_route];
    }

    private static function sMap(array $cands): array
    {
        return array_map(fn ($m) => $m['s'], $cands);
    }

    /** Active indications as plain arrays (s = position on the indication's own line). */
    public function activeIndications(): array
    {
        return WaitingIndication::active()->get()->map(fn ($w) => [
            'id' => $w->id, 's' => $w->route_pos_m, 'line' => (int) $w->line, 'lat' => $w->lat, 'lng' => $w->lng,
        ])->all();
    }

    /** @return array{0: array, 1: ?array} recommendation and the nearest waiting passenger ahead */
    private function recommend(Vehicle $v, array $all): array
    {
        $line = $v->line;
        $sJ = ($v->on_route && $line !== null) ? $v->route_pos_m : null;
        if ($sJ === null) {
            $reason = $v->on_route ? 'direction_unknown' : 'no_position';
            return [['action' => RecommendationService::CONTINUE, 'reason' => $reason, 'c_rem' => $v->remaining(), 'n_ahead' => 0, 'distance_m' => null], null];
        }
        $look = Setting::val('lookahead_m');
        $nAhead = DemandService::nAhead($all, $sJ, $look, (int) $line);                // equation 6, same line only
        $nearest = DemandService::nearestAhead($all, $sJ, $look, (int) $line);
        $dist = $nearest ? $nearest['s'] - $sJ : null;                                 // equation 4
        return [RecommendationService::decide($nAhead, $v->capacity, $v->on_board, $dist), $nearest];   // equation 7
    }

    /** The recommendation for a jeepney right now (saved with every stop). */
    public function recommendationNow(Vehicle $v): array
    {
        $this->expireStale();
        return $this->recommend($v, $this->activeIndications())[0];
    }

    /** What the driver sees: passenger-demand view + stop recommendation (equations 4, 6, 7). */
    public function driverState(Vehicle $v): array
    {
        $this->expireStale();
        $all = $this->activeIndications();
        $line = $v->line;
        $sJ = ($v->on_route && $line !== null) ? $v->route_pos_m : null;
        $age = $v->position_at ? now()->diffInSeconds($v->position_at) : null;
        $names = $this->lineNames();

        $waiting = [];
        $list = [];
        foreach ($all as $w) {
            $same = $line !== null && $w['line'] === (int) $line;
            $d = ($same && $sJ !== null) ? RouteService::distanceAhead($sJ, $w['s']) : null;
            $row = ['id' => $w['id'], 'lat' => $w['lat'], 'lng' => $w['lng'], 'route_pos_m' => $w['s'], 'line' => $w['line'],
                'same_line' => $same, 'ahead' => $d !== null, 'distance_m' => $d !== null ? round($d, 1) : null];
            $waiting[] = $row;
            if ($d !== null) {
                $list[] = $row;
            }
        }
        usort($list, fn ($a, $b) => $a['distance_m'] <=> $b['distance_m']);   // route order

        [$rec, $nearest] = $this->recommend($v, $all);
        $target = ($nearest && $rec['action'] === RecommendationService::STOP)
            ? ['lat' => $nearest['lat'], 'lng' => $nearest['lng'], 'route_pos_m' => $nearest['s']] : null;

        $open = StopLog::where('vehicle_id', $v->id)->whereNull('ended_at')->latest('started_at')->first();
        $run = Run::activeFor($v->id);
        $auto = OnBoardEvent::where('vehicle_id', $v->id)->where('source', OnBoardEvent::AUTO)->whereNull('undone_at')
            ->where('created_at', '>=', now()->subMinutes(5))->latest('id')->first();

        return [
            'vehicle' => [
                'id' => $v->id, 'plate' => $v->plate, 'capacity' => $v->capacity, 'on_board' => $v->on_board,
                'c_rem' => $v->remaining(), 'lat' => $v->lat, 'lng' => $v->lng,
                'route_pos_m' => $sJ, 'age_s' => $age, 'line' => $line, 'line_name' => $line ? ($names[$line] ?? null) : null,
            ],
            'advice_visible' => !$run || $run->mode !== Run::RECORD,
            'run' => $run ? ['id' => $run->id, 'mode' => $run->mode, 'trip_no' => $run->trip_no] : null,
            'waiting' => $waiting,
            'list' => array_slice($list, 0, 8),
            'list_more' => max(0, count($list) - 8),
            'n_route' => count($all),
            'n_ahead' => $rec['n_ahead'],
            'recommendation' => $rec,
            'target' => $target,
            'open_stop' => $open ? ['id' => $open->id, 'started_at' => $open->started_at->toIso8601String(), 'source' => $open->source,
                'is_zero_demand' => $open->is_zero_demand] : null,
            'recent_auto' => $auto ? ['id' => $auto->id, 'at' => $auto->created_at->toIso8601String()] : null,
            'sync_interval_s' => (int) Setting::val('sync_interval_s'),
            'stop_params' => [
                'slowSpeed' => Setting::val('stop_slow_speed_ms'), 'stopMove' => Setting::val('stop_move_m'),
                'stopWindow' => Setting::val('stop_window_s'), 'minStop' => Setting::val('stop_min_s'),
                'resume' => Setting::val('stop_resume_m'), 'maxAcc' => Setting::val('gps_max_accuracy_m'),
            ],
            'server_time' => now()->toIso8601String(),
        ];
    }

    // ------------------------------------------------------------------
    // Passengers on board (separate +1 / -1 events)
    // ------------------------------------------------------------------

    /**
     * Change the on-board count by delta and keep the change as an event. Atomic (row lock) and
     * idempotent by client_uid, so a retried offline request cannot count twice.
     */
    public function recordOnBoard(Vehicle $v, int $delta, string $source, ?string $uid = null, ?Carbon $at = null, ?int $indicationId = null): ?OnBoardEvent
    {
        if ($uid && ($ex = OnBoardEvent::where('client_uid', $uid)->first())) {
            return $ex;
        }
        $event = null;
        DB::transaction(function () use ($v, $delta, $source, $uid, $at, $indicationId, &$event) {
            $row = Vehicle::whereKey($v->id)->lockForUpdate()->first();
            $new = max(0, min($row->capacity, $row->on_board + $delta));
            $actual = $new - $row->on_board;
            if ($actual === 0) {
                return;
            }
            $row->forceFill(['on_board' => $new])->save();
            $run = Run::activeFor($row->id);
            $event = OnBoardEvent::create([
                'vehicle_id' => $row->id, 'delta' => $actual, 'source' => $source, 'indication_id' => $indicationId,
                'client_uid' => $uid, 'run_id' => $run?->id, 'recorded_at' => $at ?? now(),
            ]);
        });
        $v->refresh();
        if ($event) {
            $this->stops()->reclassifyFor($v, $event->recorded_at);
        }
        return $event;
    }

    /** Driver tap +1 or -1 (or a quick-set number). A +1 near a stop also closes the nearest waiting indication. */
    public function driverOnBoard(Vehicle $v, int $delta, ?string $uid = null, ?string $clientTime = null): Vehicle
    {
        $ev = $this->recordOnBoard($v, $delta, OnBoardEvent::MANUAL, $uid, self::clampTime($clientTime));
        if ($ev && $ev->delta > 0) {
            $this->detection()->onManualBoard($v->fresh(), $ev);
        }
        return $v->refresh();
    }

    public function setOnBoard(Vehicle $v, int $count, ?string $uid = null, ?string $clientTime = null): Vehicle
    {
        $v->refresh();
        $count = max(0, min($v->capacity, $count));
        $delta = $count - $v->on_board;
        return $delta === 0 ? $v : $this->driverOnBoard($v, $delta, $uid, $clientTime);
    }

    /** Undo a wrong entry (usually an automatic +1). Undoing does not reopen the indication. */
    public function undoOnBoard(Vehicle $v, int $eventId): ?OnBoardEvent
    {
        $undo = null;
        $at = null;
        DB::transaction(function () use ($v, $eventId, &$undo, &$at) {
            $ev = OnBoardEvent::where('id', $eventId)->where('vehicle_id', $v->id)
                ->where('source', '!=', OnBoardEvent::UNDO)->whereNull('undone_at')->lockForUpdate()->first();
            if (!$ev) {
                return;
            }
            $row = Vehicle::whereKey($v->id)->lockForUpdate()->first();
            $new = max(0, min($row->capacity, $row->on_board - $ev->delta));
            $actual = $new - $row->on_board;
            $row->forceFill(['on_board' => $new])->save();
            $ev->forceFill(['undone_at' => now()])->save();
            $run = Run::activeFor($row->id);
            $undo = OnBoardEvent::create(['vehicle_id' => $row->id, 'delta' => $actual, 'source' => OnBoardEvent::UNDO,
                'indication_id' => $ev->indication_id, 'run_id' => $run?->id, 'recorded_at' => now()]);
            $at = $ev->recorded_at;
        });
        $v->refresh();
        if ($at) {
            $this->stops()->reclassifyFor($v, $at);
        }
        return $undo;
    }
}
