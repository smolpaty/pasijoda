<?php

namespace App\Services;

use App\Models\OnBoardEvent;
use App\Models\PassengerTrack;
use App\Models\Setting;
use App\Models\StopLog;
use App\Models\Vehicle;
use App\Models\VehiclePosition;
use App\Models\WaitingIndication;
use Illuminate\Support\Facades\DB;

/**
 * Pickup detection (PLAN 7). A waiting passenger can be picked up by ANY jeepney.
 * Signals: moved_away, travel_together, button ("I was picked up"), stop_count (driver +1 near a stop).
 * Two signals agreeing = confirmed, one = probable, none = uncertain (the passenger is asked
 * "Did you board?" and the indication lapses after the activity window).
 * Closing removes the indication for every driver; boarding a PASIJODA jeepney adds +1 automatically.
 */
class DetectionService
{
    public function __construct(private PickupService $p)
    {
    }

    private function tracks(WaitingIndication $w): array
    {
        return $w->tracks()->where('recorded_at', '>=', now()->subSeconds(180))->orderBy('recorded_at')->get()->all();
    }

    /** Stops of PASIJODA jeepneys near the indication, on its line, after it was created. */
    private function stopsNear(WaitingIndication $w): array
    {
        $r = Setting::val('detection_radius_m');
        $stops = StopLog::where('started_at', '>=', now()->subMinutes(15))
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', $w->created_at))
            ->where(fn ($q) => $q->whereNull('line')->orWhere('line', (int) $w->line))->get();
        return $stops->filter(fn ($s) => GeoService::haversine($s->lat, $s->lng, $w->lat, $w->lng) <= $r)->values()->all();
    }

    /** Evaluate the signals on the passenger's track (called on every position report). */
    public function evaluatePassenger(WaitingIndication $w): void
    {
        if ($w->status !== WaitingIndication::ACTIVE) {
            return;
        }
        $tracks = $this->tracks($w);
        $signals = [];
        $tg = $this->travelTogether($w, $tracks);
        if ($tg) {
            $signals[] = 'travel_together';
        }
        if ($this->movedAway($w, $tracks)) {
            $signals[] = 'moved_away';
        }
        if (!$signals) {
            return;
        }
        // Only "moved away" so far, but a PASIJODA jeepney just stopped here: wait for the travel-together check.
        if (!$tg && $this->pendingBoarding($w)) {
            return;
        }
        $this->close($w, $tg ? 'boarded' : 'left', count($signals) >= 2 ? 'confirmed' : 'probable', $signals, $tg['vehicle'] ?? null, $tg['stop'] ?? null);
    }

    /** Signal 1: the phone moves along faster than walking pace, away from the waiting spot. */
    public function movedAway(WaitingIndication $w, array $tracks): bool
    {
        $n = max(2, (int) Setting::val('moved_away_readings'));
        if (count($tracks) < $n + 1) {
            return false;
        }
        $win = array_slice($tracks, -($n + 1));
        $a = $win[0];
        $z = $win[count($win) - 1];
        $dt = (float) $z->recorded_at->format('U.u') - (float) $a->recorded_at->format('U.u');
        if ($dt < 2) {
            return false;
        }
        $speed = GeoService::haversine($a->lat, $a->lng, $z->lat, $z->lng) / $dt;
        if ($speed < Setting::val('moved_away_speed_ms')) {
            return false;
        }
        $awayZ = GeoService::haversine($w->lat, $w->lng, $z->lat, $z->lng);
        $awayA = GeoService::haversine($w->lat, $w->lng, $a->lat, $a->lng);
        return $awayZ >= Setting::val('moved_away_m') && $awayZ > $awayA;
    }

    /**
     * Signal 2: a PASIJODA jeepney stopped near the indication and the passenger's phone stays close
     * to it for a few seconds after it leaves (checked for 30 to 60 s, PLAN 7.1).
     *
     * @return array{stop: StopLog, vehicle: Vehicle}|null
     */
    public function travelTogether(WaitingIndication $w, array $tracks): ?array
    {
        $win = Setting::val('travel_together_window_s');
        $maxDist = Setting::val('travel_together_m');
        $need = Setting::val('travel_together_confirm_s');

        foreach ($this->stopsNear($w) as $stop) {
            if (!$stop->ended_at) {
                continue;
            }
            $to = $stop->ended_at->copy()->addSeconds((int) $win);
            $vp = VehiclePosition::where('vehicle_id', $stop->vehicle_id)
                ->whereBetween('recorded_at', [$stop->ended_at->copy()->subSeconds(2), $to])->orderBy('recorded_at')->get()->all();
            if (!$vp) {
                continue;
            }
            $runStart = null;
            $best = 0.0;
            foreach ($tracks as $t) {
                if ($t->recorded_at->lt($stop->ended_at) || $t->recorded_at->gt($to)) {
                    continue;
                }
                $ts = (float) $t->recorded_at->format('U.u');
                $near = null;
                $nd = INF;
                foreach ($vp as $p) {
                    $dt = abs((float) $p->recorded_at->format('U.u') - $ts);
                    if ($dt < $nd) {
                        $nd = $dt;
                        $near = $p;
                    }
                }
                $ok = $near && $nd <= 4 && GeoService::haversine($t->lat, $t->lng, $near->lat, $near->lng) <= $maxDist;
                if ($ok) {
                    $runStart ??= $ts;
                    $best = max($best, $ts - $runStart);
                } else {
                    $runStart = null;
                }
            }
            if ($best >= $need) {
                $v = Vehicle::find($stop->vehicle_id);
                if ($v) {
                    return ['stop' => $stop, 'vehicle' => $v];
                }
            }
        }
        return null;
    }

    /** A PASIJODA stop near the indication is open or ended within the travel-together window. */
    private function pendingBoarding(WaitingIndication $w): bool
    {
        $limit = now()->subSeconds((int) Setting::val('travel_together_window_s') + 15);
        foreach ($this->stopsNear($w) as $s) {
            if (!$s->ended_at || $s->ended_at->gte($limit)) {
                return true;
            }
        }
        return false;
    }

    /** Uncertain: a nearby stop ended a while ago and no signal arrived. The passenger is asked "Did you board?". */
    public function askBoard(WaitingIndication $w): bool
    {
        if ($w->status !== WaitingIndication::ACTIVE) {
            return false;
        }
        if ($w->prompted_at && $w->prompted_at->gt(now()->subSeconds(180))) {
            return false;
        }
        $after = (int) Setting::val('ask_board_after_s');
        foreach ($this->stopsNear($w) as $s) {
            if ($s->ended_at && $s->ended_at->lte(now()->subSeconds($after)) && $s->ended_at->gte(now()->subMinutes(10))) {
                return true;
            }
        }
        return false;
    }

    /** Signal 3: the passenger says "I was picked up" (also the answer "Yes" to "Did you board?"). */
    public function buttonPickedUp(WaitingIndication $w): void
    {
        if ($w->status !== WaitingIndication::ACTIVE) {
            return;
        }
        $tracks = $this->tracks($w);
        $signals = ['button'];
        $tg = $this->travelTogether($w, $tracks);
        $vehicle = null;
        $stop = null;
        if ($tg) {
            $signals[] = 'travel_together';
            $vehicle = $tg['vehicle'];
            $stop = $tg['stop'];
        }
        if ($this->movedAway($w, $tracks)) {
            $signals[] = 'moved_away';
        }
        if (!$vehicle) {
            // No travel-together proof: credit the latest PASIJODA stop near the pin, if there is one.
            $stops = collect($this->stopsNear($w))->sortByDesc('started_at')->values();
            if ($stops->isNotEmpty()) {
                $stop = $stops->first();
                $vehicle = Vehicle::find($stop->vehicle_id);
            }
        }
        $this->close($w, $vehicle ? 'boarded' : 'left', count($signals) >= 2 ? 'confirmed' : 'probable', $signals, $vehicle, $stop);
    }

    /**
     * Signal 4 (server-side backup, PLAN 7.3): the driver adds +1 near a stop, so the nearest active
     * indication is closed, one per count increase, even if the passenger's phone is silent.
     * The driver's tap is the count, so no automatic +1 is added.
     */
    public function onManualBoard(Vehicle $v, OnBoardEvent $e): void
    {
        $win = (int) Setting::val('manual_plus_window_s');
        $stop = StopLog::where('vehicle_id', $v->id)->where('started_at', '<=', $e->recorded_at)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', $e->recorded_at->copy()->subSeconds($win)))
            ->latest('started_at')->first();
        $lat = $stop?->lat ?? $v->lat;
        $lng = $stop?->lng ?? $v->lng;
        $line = $stop?->line ?? $v->line;
        if ($lat === null || $lng === null || $line === null) {
            return;
        }
        $r = Setting::val('detection_radius_m');
        for ($i = 0, $n = max(1, $e->delta); $i < $n; $i++) {
            $cand = WaitingIndication::active()->where('created_at', '<=', $e->recorded_at)->where('line', (int) $line)->get()
                ->map(fn ($w) => ['w' => $w, 'd' => GeoService::haversine($lat, $lng, $w->lat, $w->lng)])
                ->filter(fn ($x) => $x['d'] <= $r)->sortBy('d')->first();
            if (!$cand) {
                break;
            }
            $this->close($cand['w'], 'boarded', 'probable', ['stop_count'], $v, $stop, false);
        }
    }

    /** Close for every driver; the reason, confidence, signals and credited jeepney are saved. */
    private function close(WaitingIndication $w, string $reason, string $confidence, array $signals, ?Vehicle $credit, ?StopLog $stop, bool $count = true): void
    {
        $at = now();
        $closed = DB::transaction(function () use ($w, $reason, $confidence, $signals, $credit, $at) {
            $row = WaitingIndication::whereKey($w->id)->lockForUpdate()->first();
            if (!$row || $row->status !== WaitingIndication::ACTIVE) {
                return false;
            }
            $row->closeAs(WaitingIndication::PICKED_UP, $reason, $at, $confidence, implode(',', $signals), $credit?->id);
            return true;
        });
        if ($closed && $reason === 'boarded' && $credit && $count) {
            // Boarded a PASIJODA jeepney: its on-board count goes up automatically (driver can undo).
            $this->p->recordOnBoard($credit, 1, OnBoardEvent::AUTO, 'auto-ind-' . $w->id, $stop?->ended_at ?? $at, $w->id);
        }
    }
}
