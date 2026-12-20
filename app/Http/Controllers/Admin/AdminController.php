<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoutePoint;
use App\Models\Run;
use App\Models\Setting;
use App\Models\StopLog;
use App\Models\SusResponse;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WaitingIndication;
use App\Services\PickupService;
use App\Services\RouteService;
use App\Services\SusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function dashboard(PickupService $service)
    {
        return view('admin.dashboard', [
            'routes' => $service->routes(),
            'names' => $service->lineNames(),
            'active' => WaitingIndication::active()->count(),
            'vehicles' => Vehicle::count(),
            'drivers' => User::where('role', User::ROLE_DRIVER)->count(),
            'pending' => User::where('role', User::ROLE_DRIVER)->where('approved', false)->count(),   //15122026 ai
            'stops' => StopLog::whereNotNull('ended_at')->count(),
            'sus' => SusResponse::count(),
        ]);
    }

    // ---------------------------- route ----------------------------

    public function routeForm(PickupService $service)
    {
        $routes = $service->routes();
        $loop = null;
        if (!$routes[1]->isEmpty() && $routes[2]->isEmpty()) {   // one line only: maybe an out-and-back loop
            [$x, $y, $k] = RouteService::splitAtTurnaround($routes[1]->points());
            $t = $routes[1]->points()[$k];
            $loop = ['k' => $k, 'lat' => $t['lat'], 'lng' => $t['lng'], 'a' => count($x), 'b' => count($y)];
        }
        return view('admin.route', ['routes' => $routes, 'names' => $service->lineNames(), 'loop' => $loop]);
    }

    /**
     * Import a route. target: 1 or 2 (one direction), or "loop" (one out-and-back line, split at its turnaround).
     * Accepts GeoJSON LineString or "lat,lng" lines.
     */
    public function routeImport(Request $request, PickupService $service)
    {
        $request->validate(['geojson' => 'nullable|string', 'file' => 'nullable|file|max:4096', 'target' => 'required|in:1,2,loop']);
        $this->abortIfLocked();
        $raw = $request->file('file') ? file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('geojson');
        $raw = trim(preg_replace('/^\xEF\xBB\xBF/', '', $raw)); // remove BOM

        if ($raw === '') {
            throw ValidationException::withMessages(['geojson' => 'Nothing received. Upload a file or paste the route.']);
        }
        if (in_array($raw[0], ['{', '['], true)) {
            json_decode($raw);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages(['geojson' => 'Invalid JSON: ' . json_last_error_msg()]);
            }
        }
        $points = $this->parseRoute($raw);
        if (count($points) < 2) {
            throw ValidationException::withMessages(['geojson' => 'The route needs at least two points. Use GeoJSON LineString ([lng, lat] pairs) or one "lat,lng" per line.']);
        }

        $target = $request->input('target');
        if ($target === 'loop') {
            [$a, $b] = RouteService::splitAtTurnaround($points);
            self::storeLines([1 => $a, 2 => $b]);
            $msg = 'Loop imported and split into two lines (' . count($a) . ' and ' . count($b) . ' points).';
        } else {
            self::storeLines([(int) $target => $points], true);
            $msg = 'Line ' . $target . ' imported: ' . count($points) . ' points.';
        }
        return redirect()->route('admin.route')->with('status', $msg);
    }

    /** Split the current single line (an out-and-back loop) at its turnaround into two lines. */
    public function routeSplit(PickupService $service)
    {
        $this->abortIfLocked();
        $routes = $service->routes();
        if ($routes[1]->isEmpty() || !$routes[2]->isEmpty()) {
            return back()->with('status', 'Nothing to split: it needs exactly one line loaded.');
        }
        [$a, $b] = RouteService::splitAtTurnaround($routes[1]->points());
        self::storeLines([1 => $a, 2 => $b]);
        return back()->with('status', 'Route split into two lines (' . count($a) . ' and ' . count($b) . ' points).');
    }

    /** Names of the two directions, shown to drivers and passengers. */
    public function lineNamesSave(Request $request)
    {
        $d = $request->validate(['line1_name' => 'nullable|string|max:40', 'line2_name' => 'nullable|string|max:40']);
        foreach (['line1_name', 'line2_name'] as $k) {
            Setting::put($k, trim((string) ($d[$k] ?? '')));
        }
        return back()->with('status', 'Direction names saved.');
    }

    /**
     * Replace route lines. $lines is [lineNumber => points]. With $keepOthers the other line stays.
     * Active indications are closed and vehicles reset, because positions refer to the old route.
     */
    public static function storeLines(array $lines, bool $keepOthers = false): void
    {
        DB::transaction(function () use ($lines, $keepOthers) {
            $q = RoutePoint::query();
            if ($keepOthers) {
                $q->whereIn('line', array_keys($lines));
            }
            $q->delete();
            foreach ($lines as $line => $points) {
                $cum = (new RouteService($points))->cumulative();      // haversine, computed once
                $rows = [];
                foreach ($points as $i => $p) {
                    $rows[] = ['line' => $line, 'seq' => $line * 1000000 + $i, 'lat' => $p['lat'], 'lng' => $p['lng'],
                        'cum_m' => round($cum[$i], 2), 'created_at' => now(), 'updated_at' => now()];
                }
                foreach (array_chunk($rows, 500) as $chunk) {
                    RoutePoint::insert($chunk);
                }
            }
            foreach (WaitingIndication::active()->get() as $w) {
                $w->closeAs(WaitingIndication::CANCELLED, 'route_changed', now());
            }
            Vehicle::query()->update(['route_pos_m' => null, 'line' => null, 'on_route' => false]);
        });
        RouteService::forgetCache();
    }

    private function abortIfLocked(): void
    {
        if (Setting::locked()) {
            throw ValidationException::withMessages(['geojson' => 'Settings are locked for the evaluation. Unlock them on the Settings page first.']);
        }
    }

    private function parseRoute(string $raw): array
    {
        $raw = trim($raw);
        $json = json_decode($raw, true);
        $coords = null;

        if (is_array($json)) {
            $geom = $json;
            if (($json['type'] ?? '') === 'FeatureCollection') {
                $geom = $json['features'][0]['geometry'] ?? [];
            } elseif (($json['type'] ?? '') === 'Feature') {
                $geom = $json['geometry'] ?? [];
            }
            if (($geom['type'] ?? '') === 'LineString') {
                $coords = $geom['coordinates'] ?? [];
            } elseif (($geom['type'] ?? '') === 'MultiLineString') {
                $coords = array_merge(...($geom['coordinates'] ?? [[]]));
            } elseif (array_is_list($json) && isset($json[0]) && is_array($json[0])) {
                $coords = $json; // plain [[lng, lat], ...]
            }
            if (is_array($coords)) {
                return array_values(array_map(fn ($c) => ['lat' => (float) $c[1], 'lng' => (float) $c[0]],
                    array_filter($coords, fn ($c) => is_array($c) && count($c) >= 2)));
            }
        }

        $points = [];
        foreach (preg_split('/\r?\n/', $raw) as $line) {
            if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)\s*$/', $line, $m)) {
                $points[] = ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
            }
        }
        return $points;
    }

    // ---------------------------- vehicles & drivers ----------------------------

    public function vehicles()
    {
        return view('admin.vehicles', ['vehicles' => Vehicle::orderBy('plate')->get()]);
    }

    public function vehicleStore(Request $request)
    {
        $data = $request->validate([
            'plate' => 'required|string|max:20|unique:vehicles,plate',
            'name' => 'nullable|string|max:60',
            'capacity' => 'required|integer|between:1,60',
        ]);
        foreach (Vehicle::all(['plate']) as $v) {
            if (Vehicle::plateKey($v->plate) === Vehicle::plateKey($data['plate'])) {
                throw ValidationException::withMessages(['plate' => 'That plate number already exists.']);
            }
        }
        Vehicle::create(['plate' => strtoupper(trim($data['plate']))] + $data);   // same as a driver's own plate
        return back()->with('status', 'Jeepney added.');
    }

    public function vehicleUpdate(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate(['capacity' => 'required|integer|between:1,60', 'name' => 'nullable|string|max:60']);
        $vehicle->update($data + ['on_board' => min($vehicle->on_board, $data['capacity'])]);
        return back()->with('status', 'Jeepney updated.');
    }

    /** Tables whose rows disappear together with a jeepney (cascade). They hold the study data. */
    private const VEHICLE_DATA = [
        'stop_logs' => 'stop logs', 'runs' => 'test runs', 'on_board_events' => 'passenger count events', 'vehicle_positions' => 'GPS positions',
    ];

    //15122026 ai: deleting a jeepney would silently delete its study data, so it is refused while data exists
    public function vehicleDestroy(Vehicle $vehicle)
    {
        $held = [];
        foreach (self::VEHICLE_DATA as $table => $label) {
            $n = DB::table($table)->where('vehicle_id', $vehicle->id)->count();
            if ($n > 0) {
                $held[] = $n . ' ' . $label;
            }
        }
        if ($held) {
            return back()->withErrors(['vehicle' => 'Jeepney ' . $vehicle->plate . ' still has study data (' . implode(', ', $held)
                . '). Deleting it would delete that data. Export what you need, then clear the data on Data & admins first.']);
        }
        User::where('vehicle_id', $vehicle->id)->update(['vehicle_id' => null]);
        $vehicle->delete();
        return back()->with('status', 'Jeepney deleted.');
    }

    public function drivers()
    {
        $drivers = User::where('role', User::ROLE_DRIVER)->with('vehicle')->orderBy('name')->get();
        return view('admin.drivers', [
            'drivers' => $drivers,
            'vehicles' => Vehicle::orderBy('plate')->get(),
            // vehicle_id => driver names, only where two or more drivers use the same jeepney
            'shared' => $drivers->whereNotNull('vehicle_id')->groupBy('vehicle_id')->filter(fn ($g) => $g->count() > 1)
                ->map(fn ($g) => $g->pluck('name')->all()),   //15122026 ai
        ]);
    }

    public function driverStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);
        User::create([
            'name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']),
            'role' => User::ROLE_DRIVER, 'vehicle_id' => $data['vehicle_id'] ?? null, 'approved' => true,
        ]);
        return back()->with('status', 'Driver account created.');
    }

    public function driverUpdate(Request $request, User $user)
    {
        abort_unless($user->isDriver(), 404);
        $data = $request->validate(['vehicle_id' => 'nullable|exists:vehicles,id', 'password' => 'nullable|string|min:8']);
        //12102026 start pat Plate Assign
        $newVehicle = $data['vehicle_id'] ?? null;
        if ((int) $newVehicle !== (int) $user->vehicle_id && $user->hasOpenRun()) {
            return back()->withErrors(['vehicle_id' => 'A test run is still open for this driver\'s jeepney. End it on the Test runs page first.']);
        }
        //12102026 end pat
        $user->vehicle_id = $newVehicle;
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        return back()->with('status', 'Driver updated.');
    }

    //15122026 ai: approve a self-registered driver (needs a jeepney)
    public function driverApprove(User $user)
    {
        abort_unless($user->isDriver(), 404);
        if (!$user->vehicle_id) {
            return back()->withErrors(['vehicle_id' => 'Choose a jeepney for ' . $user->name . ' and save before approving.']);
        }
        $user->approved = true;
        $user->save();
        return back()->with('status', $user->name . ' approved.')->with('hl', $user->id);   //15122026 ai: row flashes once
    }

    public function driverDestroy(User $user)
    {
        abort_unless($user->isDriver(), 404);
        $user->delete();
        return back()->with('status', 'Driver account deleted.');
    }

    // ---------------------------- stops (zero demand stops, STA) ----------------------------

    public function stops(Request $request)
    {
        $base = StopLog::whereNotNull('ended_at');
        if ($request->filled('run')) {
            $base->where('run_id', (int) $request->input('run'));
        }
        if ($request->filled('scenario')) {
            $base->where('scenario_code', $request->input('scenario'));
        }
        $all = (clone $base)->get();
        $pickups = $all->where('stop_type', 'pickup')->where('in_terminal', false);   // only pickup stops outside terminals count
        $nPickups = $pickups->count();
        $z = $pickups->where('is_zero_demand', true)->count();                         // Z
        $tBar = Setting::val('avg_stop_seconds');                                      // representative average from observation
        $meanPickup = $pickups->avg('duration_s');

        $byScenario = [];
        foreach ($pickups->groupBy(fn ($r) => $r->scenario_code ?: '-') as $code => $g) {
            $byScenario[$code] = ['pickups' => $g->count(), 'z' => $g->where('is_zero_demand', true)->count()];
        }
        ksort($byScenario);
        $byRun = [];   // for the chart: zero demand percentage per test run
        foreach ($pickups->whereNotNull('run_id')->groupBy('run_id') as $run => $g) {
            $byRun[$run] = ['pickups' => $g->count(), 'z' => $g->where('is_zero_demand', true)->count()];
        }
        ksort($byRun);

        return view('admin.stops', [
            'logs' => (clone $base)->with(['vehicle', 'driver'])->latest('started_at')->limit(200)->get(),
            'counts' => [
                'all' => $all->count(), 'pickup' => $all->where('stop_type', 'pickup')->count(),
                'dropoff' => $all->where('stop_type', 'dropoff')->count(), 'none' => $all->where('stop_type', 'none')->count(),
                'terminal' => $all->where('in_terminal', true)->count(), 'review' => $all->where('needs_review', true)->count(),
            ],
            'nPickups' => $nPickups, 'z' => $z,
            'zPercent' => $nPickups > 0 ? round($z / $nPickups * 100, 1) : null,       // zero demand percentage
            'tBar' => $tBar, 'meanPickup' => $meanPickup,
            'staObserved' => $z * $tBar,                                               // equation 8
            'staLogged' => $meanPickup !== null ? $z * $meanPickup : null,
            'byScenario' => $byScenario,
            'byRun' => $byRun,
            'runs' => Run::orderByDesc('id')->limit(50)->get(),
            'filters' => ['run' => $request->input('run'), 'scenario' => $request->input('scenario')],
        ]);
    }

    public function stopsCsv()
    {
        $rows = StopLog::with(['vehicle', 'driver'])->orderBy('started_at')->cursor();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'run_id', 'scenario', 'vehicle', 'driver', 'line', 'started_at', 'ended_at', 'duration_s', 'stop_type',
                'in_terminal', 'boarded', 'alighted', 'route_pos_m', 'lat', 'lng', 'gps_accuracy_m', 'active_at_start',
                'nearest_indication_m', 'is_zero_demand', 'recommendation_at_start', 'needs_review', 'source']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->id, $r->run_id, $r->scenario_code, $r->vehicle?->plate, $r->driver?->name, $r->line,
                    $r->started_at, $r->ended_at, $r->duration_s, $r->stop_type, $r->in_terminal ? 1 : 0,
                    $r->boarded_count, $r->alighted_count, $r->route_pos_m, $r->lat, $r->lng, $r->accuracy_m,
                    $r->active_at_start, $r->nearest_indication_m, $r->is_zero_demand ? 1 : 0, $r->recommendation_at_start,
                    $r->needs_review ? 1 : 0, $r->source]);
            }
            fclose($out);
        }, 'stop_logs_' . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    // ---------------------------- settings ----------------------------

    public function settings()
    {
        $values = [];
        foreach (Setting::KEYS as $k) {
            $values[$k] = Setting::val($k);
        }
        return view('admin.settings', ['values' => $values, 'locked' => Setting::locked()]);
    }

    public function settingsUpdate(Request $request)
    {
        if (Setting::locked()) {
            return back()->withErrors(['locked' => 'Settings are locked for the evaluation. Unlock them first.']);
        }
        $rules = [];
        foreach (Setting::KEYS as $k) {
            $rules[$k] = 'required|numeric|min:0';
        }
        $data = $request->validate($rules);
        foreach ($data as $k => $v) {
            Setting::put($k, (string) $v);
        }
        return back()->with('status', 'Settings saved.');
    }

    /** Lock the settings before the formal evaluation, unlock to change them. */
    public function settingsLock(Request $request)
    {
        Setting::put('settings_locked', $request->boolean('lock') ? '1' : '0');
        return back()->with('status', $request->boolean('lock') ? 'Settings locked.' : 'Settings unlocked.');
    }

    // ---------------------------- SUS ----------------------------

    public function sus()
    {
        $all = SusResponse::latest()->get();
        $counted = $all->where('excluded', false);   // excluded responses are listed but not used
        $byType = [];
        foreach (['passenger', 'driver'] as $t) {
            $scores = $counted->where('respondent_type', $t)->pluck('score')->all();
            $byType[$t] = ['n' => count($scores), 'mean' => SusService::mean($scores)];
        }
        $overall = SusService::mean($counted->pluck('score')->all());
        // score spread in bands of 10 (0-9, 10-19, ... 90-100) for the chart
        $bands = array_fill(0, 10, 0);
        foreach ($counted as $r) {
            $bands[min(9, (int) floor($r->score / 10))]++;
        }
        return view('admin.sus', ['all' => $all->take(100), 'byType' => $byType, 'overall' => $overall,
            'n' => $counted->count(), 'nExcluded' => $all->count() - $counted->count(), 'bands' => $bands,
            'benchmark' => (float) config('pickup.sus_benchmark')]);
    }

    /** Leave a response out of the means (test answers, duplicates), or put it back. */
    public function susExclude(SusResponse $response)
    {
        $response->excluded = !$response->excluded;
        $response->save();
        return back()->with('status', 'Response #' . $response->id . ($response->excluded ? ' excluded.' : ' counted again.'));
    }

    // ---------------------------- live map (dashboard) ----------------------------

    /** Jeepneys and active waiting passengers, for the dashboard map. Polled every few seconds. */
    public function live(PickupService $service)
    {
        $service->expireStale();
        $stale = (int) Setting::val('stale_after_s');
        $vehicles = Vehicle::whereNotNull('position_at')->get()->map(function (Vehicle $v) use ($stale) {
            $age = max(0, now()->diffInSeconds($v->position_at));
            return ['id' => $v->id, 'plate' => $v->plate, 'lat' => $v->lat, 'lng' => $v->lng, 'line' => $v->line,
                'on_board' => (int) $v->on_board, 'capacity' => (int) $v->capacity, 'age_s' => $age, 'stale' => $age > $stale];
        })->values();
        $waiting = WaitingIndication::active()->get(['id', 'lat', 'lng', 'line', 'created_at'])->map(fn ($w) => [
            'id' => $w->id, 'lat' => $w->lat, 'lng' => $w->lng, 'line' => $w->line,
            'since_s' => $w->created_at ? max(0, now()->diffInSeconds($w->created_at)) : null,
        ])->values();
        return response()->json(['vehicles' => $vehicles, 'waiting' => $waiting, 'server_time' => now()->toIso8601String()]);
    }
}
