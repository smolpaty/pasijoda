<?php

//12102026 start pat (auto stops)
namespace App\Services;

use App\Models\Setting;
use App\Models\StopLog;
use App\Models\Vehicle;
use App\Models\WaitingIndication;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Stops detected on the driver's phone, and their type from boarding events. */
class StopService
{
    public function __construct(private PickupService $pickup)
    {
    }

    public static function type(array $deltas): string
    {
        if (!$deltas) {
            return 'none';
        }
        return max($deltas) > 0 ? 'pickup' : 'dropoff';
    }

    public function record(Vehicle $v, int $driverId, float $lat, float $lng, Carbon $start, Carbon $end): StopLog
    {
        $routes = $this->pickup->routes();
        $match = isset($routes[$v->line]) ? $routes[$v->line]->position($lat, $lng) : null;
        $terminal = false;
        foreach ($routes as $r) {
            $p = $r->points();
            foreach ([$p[0], end($p)] as $t) {
                $terminal = $terminal || GeoService::haversine($lat, $lng, $t['lat'], $t['lng']) <= Setting::val('terminal_zone_m');
            }
        }

        // Indications active at the stop's start (PLAN 6.2), same line, straight-line distance.
        $window = (int) round(Setting::val('activity_window_min') * 60);
        $dist = WaitingIndication::where('line', $v->line ?? 0)
            ->where('created_at', '<=', $start)
            ->where('last_seen_at', '>=', $start->copy()->subSeconds($window))
            ->where(fn ($q) => $q->whereNull('closed_at')->orWhere('closed_at', '>', $start))
            ->get()->map(fn ($w) => GeoService::haversine($lat, $lng, $w->lat, $w->lng));
        $near = $dist->filter(fn ($d) => $d <= Setting::val('distance_threshold_m'))->count();

        $stop = StopLog::firstOrCreate(['vehicle_id' => $v->id, 'started_at' => $start], [
            'driver_id' => $driverId, 'lat' => $lat, 'lng' => $lng, 'line' => $v->line,
            'route_pos_m' => $match['s'] ?? 0, 'ended_at' => $end, 'duration_s' => (int) abs($end->diffInSeconds($start)),
            'active_at_start' => $near, 'is_zero_demand' => $near === 0,
            'in_terminal' => $terminal, 'nearest_m' => $dist->min(), 'type' => 'none',
        ]);
        $this->classify($stop);
        return $stop;
    }

    /** Re-run after each on-board change: a manual +1 may arrive shortly after the stop. */
    public function classify(StopLog $stop): void
    {
        $deltas = DB::table('onboard_events')->where('vehicle_id', $stop->vehicle_id)
            ->whereBetween('created_at', [$stop->started_at, $stop->ended_at->copy()->addSeconds((int) Setting::val('manual_add_window_s'))])
            ->pluck('delta')->map(fn ($d) => (int) $d)->all();
        $stop->update(['type' => self::type($deltas)]);

        $boarded = array_sum(array_filter($deltas, fn ($d) => $d > 0)) - $stop->picked_up_count;
        if ($boarded > 0) {
            // One indication closed per boarding, nearest first.
            $m = Setting::val('distance_threshold_m');
            $close = WaitingIndication::active()->where('line', $stop->line ?? 0)->get()
                ->map(fn ($w) => [$w, GeoService::haversine($stop->lat, $stop->lng, $w->lat, $w->lng)])
                ->filter(fn ($x) => $x[1] <= $m)->sortBy(fn ($x) => $x[1])->take($boarded);
            foreach ($close as [$w]) {
                $w->update(['status' => WaitingIndication::PICKED_UP, 'vehicle_id' => $stop->vehicle_id,
                    'closed_at' => now(), 'closed_reason' => 'picked_up']);
            }
            $stop->increment('picked_up_count', $close->count());
        }
    }
}
//12102026 end pat
