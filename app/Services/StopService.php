<?php

namespace App\Services;

use App\Exceptions\OffRouteException;
use App\Models\OnBoardEvent;
use App\Models\Run;
use App\Models\ScenarioMark;
use App\Models\Setting;
use App\Models\StopLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WaitingIndication;
use Carbon\Carbon;

/**
 * Stop log: from "the jeepney stopped" to a number in Z (PLAN 6.1).
 *  - start(): where, when, on which line, terminal or not, and the zero demand test inputs
 *    (indications active at the stop's start within the distance threshold, same line).
 *  - end(): when it ended; classify(): type from the on-board events, zero demand flag.
 * Z counts only pickup stops (someone boarded), outside terminal zones.
 */
class StopService
{
    public function __construct(private PickupService $p)
    {
    }

    /**
     * @param array{started_at?: ?string, lat?: mixed, lng?: mixed, accuracy?: mixed, source?: ?string, client_uid?: ?string, rec_shown?: ?string} $d
     * @throws OffRouteException
     */
    public function start(Vehicle $v, ?User $driver, array $d): StopLog
    {
        $uid = $d['client_uid'] ?? null;
        if ($uid && ($ex = StopLog::where('client_uid', $uid)->first())) {
            return $ex;
        }
        $this->p->expireStale();

        $open = StopLog::where('vehicle_id', $v->id)->whereNull('ended_at')->latest('started_at')->first();
        if ($open) {
            if ($open->started_at->lt(now()->subMinutes(10))) {
                // A stop nobody ended (forgotten tap): close it and flag it for review.
                $open->forceFill(['needs_review' => true])->save();
                $this->end($v, ['client_uid' => $open->client_uid]);
            } else {
                return $open;
            }
        }

        $lat = isset($d['lat']) ? (float) $d['lat'] : $v->lat;
        $lng = isset($d['lng']) ? (float) $d['lng'] : $v->lng;
        if ($lat === null || $lng === null) {
            throw new OffRouteException('The jeepney position is not known yet.');
        }
        $cands = $this->p->candidates($lat, $lng);
        if (!$cands) {
            throw new OffRouteException('The jeepney position is not on the established route.');
        }
        if ($v->line !== null && isset($cands[(int) $v->line])) {
            $line = (int) $v->line;
        } else {
            uasort($cands, fn ($a, $b) => $a['delta'] <=> $b['delta']);
            $line = array_key_first($cands);
        }
        $s = $cands[$line]['s'];
        $t0 = PickupService::clampTime($d['started_at'] ?? null);

        // Zero demand test inputs, evaluated at the stop's start time (PLAN 6.2), straight-line distance.
        $thr = Setting::val('distance_threshold_m');
        $active = WaitingIndication::activeAt($t0)->where('line', $line)->whereBetween('route_pos_m', [$s - 500, $s + 500])->get();
        $count = 0;
        $nearest = null;
        foreach ($active as $w) {
            $dist = GeoService::haversine($lat, $lng, $w->lat, $w->lng);
            if ($dist <= $thr) {
                $count++;
            }
            if ($nearest === null || $dist < $nearest) {
                $nearest = $dist;
            }
        }

        $run = Run::where('vehicle_id', $v->id)->where('started_at', '<=', $t0)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', $t0))->latest('started_at')->first();
        $mark = $run ? ScenarioMark::where('run_id', $run->id)->where('started_at', '<=', $t0)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', $t0))->latest('started_at')->first() : null;

        $rec = $d['rec_shown'] ?? null;
        if (!in_array($rec, ['STOP', 'CONTINUE'], true)) {
            $rec = $this->p->recommendationNow($v)['action'];
        }

        return StopLog::create([
            'vehicle_id' => $v->id, 'driver_id' => $driver?->id,
            'lat' => $lat, 'lng' => $lng, 'accuracy_m' => isset($d['accuracy']) ? (float) $d['accuracy'] : null,
            'route_pos_m' => $s, 'line' => $line, 'in_terminal' => $this->inTerminal($lat, $lng),
            'stop_type' => 'pending', 'active_at_start' => $count,
            'nearest_indication_m' => $nearest !== null ? round($nearest, 2) : null,
            'is_zero_demand' => false, 'recommendation_at_start' => $rec,
            'run_id' => $run?->id, 'scenario_code' => $mark?->code,
            'source' => ($d['source'] ?? 'manual') === 'auto' ? 'auto' : 'manual',
            'client_uid' => $uid, 'started_at' => $t0,
        ]);
    }

    /** @param array{ended_at?: ?string, client_uid?: ?string} $d */
    public function end(Vehicle $v, array $d): ?StopLog
    {
        $uid = $d['client_uid'] ?? null;
        $stop = $uid ? StopLog::where('client_uid', $uid)->first() : null;
        $stop ??= StopLog::where('vehicle_id', $v->id)->whereNull('ended_at')->latest('started_at')->first();
        if (!$stop || (int) $stop->vehicle_id !== (int) $v->id) {
            return null;
        }
        if ($stop->ended_at) {
            return $stop;
        }
        $t1 = PickupService::clampTime($d['ended_at'] ?? null);
        if ($t1->lt($stop->started_at)) {
            $t1 = $stop->started_at->copy();
        }
        $stop->forceFill(['ended_at' => $t1, 'duration_s' => (int) abs($stop->started_at->diffInSeconds($t1))])->save();
        $this->classify($stop->fresh());
        return $stop->fresh();
    }

    /** Stop type from on-board changes: any boarding = pickup, only alighting = dropoff, none = none (PLAN 6.1 step 4). */
    public static function type(array $deltas): string
    {
        $plus = array_sum(array_filter($deltas, fn ($d) => $d > 0));
        $minus = array_sum(array_filter($deltas, fn ($d) => $d < 0));
        return $plus > 0 ? 'pickup' : ($minus < 0 ? 'dropoff' : 'none');
    }

    /**
     * Type from the on-board events (PLAN 6.1 step 4): any +1 in the window = pickup stop; only -1 = drop-off;
     * none = not a pickup. Events count from the start until the manual window after the end.
     */
    public function classify(StopLog $s): void
    {
        $win = (int) Setting::val('manual_plus_window_s');
        $to = $s->ended_at ? $s->ended_at->copy()->addSeconds($win) : now();
        $events = OnBoardEvent::where('vehicle_id', $s->vehicle_id)->where('source', '!=', OnBoardEvent::UNDO)
            ->whereNull('undone_at')->whereBetween('recorded_at', [$s->started_at, $to])->get();
        $plus = (int) $events->where('delta', '>', 0)->sum('delta');
        $minus = (int) abs($events->where('delta', '<', 0)->sum('delta'));

        $type = !$s->ended_at ? 'pending' : self::type($events->pluck('delta')->map(fn ($d) => (int) $d)->all());
        $zero = $type === 'pickup' && !$s->in_terminal && (int) $s->active_at_start === 0;

        $review = false;
        if ($s->ended_at && !$s->in_terminal) {
            $thr = Setting::val('distance_threshold_m');
            if ($type === 'none' && $s->active_at_start > 0) {
                $review = true;   // someone was waiting here but nobody was counted
            }
            if ($zero && $s->nearest_indication_m !== null && $s->nearest_indication_m <= 2 * $thr) {
                $review = true;   // borderline: an indication was close but outside the threshold
            }
        }

        $picked = $s->ended_at ? WaitingIndication::where('vehicle_id', $s->vehicle_id)->where('closed_reason', 'boarded')
            ->whereBetween('closed_at', [$s->started_at, $to->copy()->addSeconds(60)])->count() : 0;

        $s->forceFill([
            'stop_type' => $type, 'boarded_count' => $plus, 'alighted_count' => $minus,
            'is_zero_demand' => $zero, 'needs_review' => $review || $s->needs_review, 'picked_up_count' => $picked,
        ])->save();
    }

    /** A boarding event changed: re-check the stops it may belong to. */
    public function reclassifyFor(Vehicle $v, Carbon $at): void
    {
        $win = (int) Setting::val('manual_plus_window_s');
        $stops = StopLog::where('vehicle_id', $v->id)->where('started_at', '<=', $at)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', $at->copy()->subSeconds($win)))->get();
        foreach ($stops as $s) {
            $this->classify($s);
        }
    }

    /** Inside a terminal zone around either end of a route line. */
    public function inTerminal(float $lat, float $lng): bool
    {
        $r = Setting::val('terminal_radius_m');
        foreach ($this->p->terminals() as $t) {
            if (GeoService::haversine($lat, $lng, $t['lat'], $t['lng']) <= $r) {
                return true;
            }
        }
        return false;
    }
}
