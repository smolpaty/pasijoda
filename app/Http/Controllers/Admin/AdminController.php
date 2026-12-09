<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoutePoint;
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
            'active' => WaitingIndication::active()->count(),
            'vehicles' => Vehicle::count(),
            'drivers' => User::where('role', User::ROLE_DRIVER)->count(),
            'stops' => StopLog::whereNotNull('ended_at')->count(),
            'sus' => SusResponse::count(),
        ]);
    }

    // ---------------------------- route ----------------------------

    public function routeForm(PickupService $service)
    {
        return view('admin.route', ['routes' => $service->routes()]);
    }

//12102026 start pat (two lines)
    /** Import one or both lines from GeoJSON (LineString) or "lat,lng" lines. */
    public function routeImport(Request $request, PickupService $service)
    {
        $request->validate([
            'geojson1' => 'nullable|string', 'file1' => 'nullable|file|max:2048',
            'geojson2' => 'nullable|string', 'file2' => 'nullable|file|max:2048',
        ]);

        $lines = [];
        foreach ([1, 2] as $n) {
            $raw = $request->file("file$n") ? file_get_contents($request->file("file$n")->getRealPath()) : (string) $request->input("geojson$n");
            $raw = trim(preg_replace('/^\xEF\xBB\xBF/', '', $raw)); // alisin ang BOM
            if ($raw === '') {
                continue;
            }
            if (in_array($raw[0], ['{', '['], true)) {
                json_decode($raw);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw ValidationException::withMessages(["geojson$n" => 'Sira ang JSON: ' . json_last_error_msg()]);
                }
            }
            $lines[$n] = $this->parseRoute($raw);
            if (count($lines[$n]) < 2) {
                throw ValidationException::withMessages(["geojson$n" => 'The line needs at least two points. Use GeoJSON LineString ([lng, lat] pairs) or one "lat,lng" per line.']);
            }
        }
        if (!$lines) {
            throw ValidationException::withMessages(['geojson1' => 'Walang natanggap na laman. Mag-upload ng file o i-paste ang route.']);
        }

        DB::transaction(function () use ($lines) {
            foreach ($lines as $n => $points) {
                $cum = (new RouteService($points))->cumulative();   // haversine, computed once
                RoutePoint::where('line', $n)->delete();
                foreach ($points as $i => $p) {
                    RoutePoint::create(['line' => $n, 'seq' => $i, 'lat' => $p['lat'], 'lng' => $p['lng'], 'cum_m' => round($cum[$i], 2)]);
                }
            }
            // Old matches refer to the old route.
            WaitingIndication::open()->update(['status' => WaitingIndication::CANCELLED, 'closed_at' => now(), 'closed_reason' => 'route_changed']);
            Vehicle::query()->update(['route_pos_m' => null, 'line' => null, 'anchor_lat' => null, 'anchor_lng' => null]);
        });
        $service->forgetRoute();

        return redirect()->route('admin.route')->with('status', 'Route imported: line ' . implode(' and ', array_keys($lines)) . '.');
    }
//12102026 end pat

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
            'plate' => 'required|string|max:30|unique:vehicles,plate',
            'name' => 'nullable|string|max:60',
            'capacity' => 'required|integer|between:1,60',
        ]);
        Vehicle::create($data);
        return back()->with('status', 'Jeepney added.');
    }

    public function vehicleUpdate(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate(['capacity' => 'required|integer|between:1,60', 'name' => 'nullable|string|max:60']);
        $vehicle->update($data + ['on_board' => min($vehicle->on_board, $data['capacity'])]);
        return back()->with('status', 'Jeepney updated.');
    }

    public function vehicleDestroy(Vehicle $vehicle)
    {
        $vehicle->delete();
        return back()->with('status', 'Jeepney deleted.');
    }

    public function drivers()
    {
        return view('admin.drivers', [
            'drivers' => User::where('role', User::ROLE_DRIVER)->with('vehicle')->orderBy('name')->get(),
            'vehicles' => Vehicle::orderBy('plate')->get(),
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
            'role' => User::ROLE_DRIVER, 'vehicle_id' => $data['vehicle_id'] ?? null,
        ]);
        return back()->with('status', 'Driver account created.');
    }

    public function driverUpdate(Request $request, User $user)
    {
        abort_unless($user->isDriver(), 404);
        $data = $request->validate(['vehicle_id' => 'nullable|exists:vehicles,id', 'password' => 'nullable|string|min:8']);
        $user->vehicle_id = $data['vehicle_id'] ?? null;
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        return back()->with('status', 'Driver updated.');
    }

    public function driverDestroy(User $user)
    {
        abort_unless($user->isDriver(), 404);
        $user->delete();
        return back()->with('status', 'Driver account deleted.');
    }

    // ---------------------------- stops (zero demand stops, STA) ----------------------------

    public function stops()
    {
        $done = StopLog::whereNotNull('ended_at');
        $total = (clone $done)->count();
//12102026 start pat (Z rule)
        // Only pickup stops outside terminals count (null type = old manual stop).
        $done->where('in_terminal', false)->where(fn ($q) => $q->whereNull('type')->orWhere('type', 'pickup'));
        $total = (clone $done)->count();
        $z = (clone $done)->where('is_zero_demand', true)->count();                // Z
//12102026 end pat
        $meanLogged = (clone $done)->avg('duration_s');
        $tBar = Setting::val('avg_stop_seconds');                                    // representative average from observation

        return view('admin.stops', [
            'logs' => StopLog::with(['vehicle', 'driver'])->latest('started_at')->limit(200)->get(),
            'total' => $total, 'z' => $z,
            'meanLogged' => $meanLogged,
            'tBar' => $tBar,
            'staObserved' => $z * $tBar,                                              // equation 8
            'staLogged' => $meanLogged !== null ? $z * $meanLogged : null,
        ]);
    }

    public function stopsCsv()
    {
        $rows = StopLog::with(['vehicle', 'driver'])->orderBy('started_at')->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'vehicle', 'driver', 'started_at', 'ended_at', 'duration_s', 'route_pos_m', 'active_at_start', 'is_zero_demand', 'picked_up_count']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->id, $r->vehicle?->plate, $r->driver?->name, $r->started_at, $r->ended_at, $r->duration_s,
                    $r->route_pos_m, $r->active_at_start, $r->is_zero_demand ? 1 : 0, $r->picked_up_count]);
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
        return view('admin.settings', ['values' => $values, 'locked' => Setting::isLocked()]);
    }

    public function settingsUpdate(Request $request)
    {
        if (Setting::isLocked()) {
            return back()->withErrors(['settings' => 'Settings are locked for the formal evaluation.']);
        }
        $rules = [];
        foreach (Setting::KEYS as $k) {
            $rules[$k] = 'required|numeric|min:0';
        }
        $data = $request->validate($rules);
        foreach ($data as $k => $v) {
            Setting::updateOrCreate(['name' => $k], ['value' => (string) $v]);
        }
        return back()->with('status', 'Settings saved.');
    }

    public function settingsLock()
    {
        Setting::setLocked(true);
        return back()->with('status', 'Settings locked. Unlock on the server with: php artisan pickup:unlock-settings');
    }

    // ---------------------------- SUS ----------------------------

    public function sus()
    {
        $all = SusResponse::latest()->get();
        $byType = [];
        foreach (['passenger', 'driver'] as $t) {
            $scores = $all->where('respondent_type', $t)->pluck('score')->all();
            $byType[$t] = ['n' => count($scores), 'mean' => SusService::mean($scores)];
        }
        $overall = SusService::mean($all->pluck('score')->all());
        return view('admin.sus', ['all' => $all->take(100), 'byType' => $byType, 'overall' => $overall,
            'n' => $all->count(), 'benchmark' => (float) config('pickup.sus_benchmark'),
            'label' => $overall !== null ? SusService::label($overall, (float) config('pickup.sus_benchmark')) : null]);
    }
}
