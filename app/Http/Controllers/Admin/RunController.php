<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObserverNote;
use App\Models\Run;
use App\Models\ScenarioMark;
use App\Models\Setting;
use App\Models\StopLog;
use App\Models\Vehicle;
use App\Models\VehiclePosition;
use Illuminate\Http\Request;

/** Test runs (advice or record mode), scenario markers S1..S5, observer notes and the stop-detection calibration page. */
class RunController extends Controller
{
    public const SCENARIOS = [
        'S1' => 'S1: no pickup demand, empty jeepney',
        'S2' => 'S2: demand ahead, seats available',
        'S3' => 'S3: demand ahead, jeepney full',
        'S4' => 'S4: demand behind or in the other direction',
        'S5' => 'S5: indication lapses before the jeepney arrives',
    ];

    public function index()
    {
        $runs = Run::with(['vehicle', 'marks'])->orderByDesc('id')->limit(30)->get();
        return view('admin.runs', [
            'runs' => $runs,
            'vehicles' => Vehicle::orderBy('plate')->get(),
            'scenarios' => self::SCENARIOS,
            'locked' => Setting::locked(),
            'notes' => ObserverNote::with('run')->latest('noted_at')->limit(20)->get(),
        ]);
    }

    public function start(Request $request)
    {
        $d = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'mode' => 'required|in:advice,record',
            'trip_no' => 'nullable|integer|min:1|max:999',
            'notes' => 'nullable|string|max:200',
        ]);
        // One open run per vehicle: close the previous one.
        Run::where('vehicle_id', $d['vehicle_id'])->whereNull('ended_at')->update(['ended_at' => now()]);
        $run = Run::create($d + ['trip_no' => $d['trip_no'] ?? 1, 'started_at' => now()]);
        return back()->with('status', 'Run #' . $run->id . ' started (' . $d['mode'] . ' mode).');
    }

    public function end(Run $run)
    {
        $now = now();
        $run->marks()->whereNull('ended_at')->update(['ended_at' => $now]);
        $run->update(['ended_at' => $now]);
        return back()->with('status', 'Run #' . $run->id . ' ended.');
    }

    /** Start or end a scenario stretch. Stops that begin inside the stretch are tagged with its code. */
    public function scenario(Request $request, Run $run)
    {
        $d = $request->validate(['code' => 'required|in:S1,S2,S3,S4,S5', 'action' => 'required|in:start,end']);
        if ($d['action'] === 'start') {
            $run->marks()->whereNull('ended_at')->update(['ended_at' => now()]);
            $run->marks()->create(['code' => $d['code'], 'started_at' => now()]);
            return back()->with('status', $d['code'] . ' started on run #' . $run->id . '.');
        }
        $run->marks()->whereNull('ended_at')->where('code', $d['code'])->update(['ended_at' => now()]);
        return back()->with('status', $d['code'] . ' ended.');
    }

    /** An observer notes "the jeepney really stopped now". Used to check the automatic stop detection. */
    public function note(Request $request, Run $run)
    {
        $d = $request->validate(['note' => 'nullable|string|max:200']);
        ObserverNote::create(['run_id' => $run->id, 'vehicle_id' => $run->vehicle_id, 'noted_at' => now(), 'note' => $d['note'] ?? 'stop']);
        return back()->with('status', 'Note saved.');
    }

    public function calibration(Request $request)
    {
        return view('admin.calibration', [
            'runs' => Run::with('vehicle')->orderByDesc('id')->limit(50)->get(),
            'params' => [
                'slowSpeed' => Setting::val('stop_slow_speed_ms'), 'stopMove' => Setting::val('stop_move_m'),
                'stopWindow' => Setting::val('stop_window_s'), 'minStop' => Setting::val('stop_min_s'),
                'resume' => Setting::val('stop_resume_m'), 'maxAcc' => Setting::val('gps_max_accuracy_m'),
            ],
        ]);
    }

    /** Recorded 1 Hz trail, observer notes and detected stops of one run, for the calibration page. */
    public function calibrationData(Request $request)
    {
        $run = Run::findOrFail((int) $request->query('run'));
        $to = $run->ended_at ?? now();
        $fixes = VehiclePosition::where('vehicle_id', $run->vehicle_id)->whereBetween('recorded_at', [$run->started_at, $to])
            ->orderBy('recorded_at')->limit(20000)->get(['lat', 'lng', 'accuracy_m', 'speed_ms', 'recorded_at'])
            ->map(fn ($f) => [
                't' => $f->recorded_at->getTimestamp() + $f->recorded_at->micro / 1e6, 'lat' => $f->lat, 'lng' => $f->lng,
                'acc' => $f->accuracy_m, 'speed' => $f->speed_ms,
            ])->all();
        return response()->json([
            'fixes' => $fixes,
            'notes' => ObserverNote::where('run_id', $run->id)->orderBy('noted_at')->get()->map(fn ($n) => ['t' => $n->noted_at->getTimestamp(), 'note' => $n->note])->all(),
            'stops' => StopLog::where('run_id', $run->id)->orderBy('started_at')->get()->map(fn ($s) => [
                'start' => $s->started_at->getTimestamp(), 'end' => $s->ended_at?->getTimestamp(), 'type' => $s->stop_type,
            ])->all(),
        ]);
    }
}
