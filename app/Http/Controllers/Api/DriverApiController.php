<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OffRouteException;
use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Services\PickupService;
use Illuminate\Http\Request;

class DriverApiController extends Controller
{
    public function __construct(private PickupService $service)
    {
    }

    private function vehicle(Request $request): Vehicle
    {
        $vehicle = $request->user()->vehicle;
        abort_unless($vehicle, 422, 'No jeepney is assigned to this driver. Ask the admin.');
        return $vehicle;
    }

    /** Passenger-demand view and stop recommendation. */
    public function state(Request $request)
    {
        return response()->json($this->service->driverState($this->vehicle($request)->fresh()));
    }

    /** Periodic jeepney position update. */
    public function position(Request $request)
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
        ]);
        $res = $this->service->updateVehiclePosition($this->vehicle($request), (float) $data['lat'], (float) $data['lng'],
            isset($data['accuracy']) ? (float) $data['accuracy'] : null);
        return response()->json(['ok' => true] + $res);
    }

    /** Passengers on board, entered by the driver. Send `on_board` or `delta`. */
    public function onBoard(Request $request)
    {
        $data = $request->validate(['on_board' => 'nullable|integer|min:0', 'delta' => 'nullable|integer|between:-50,50']);
        $v = $this->vehicle($request);
        $count = isset($data['on_board']) ? (int) $data['on_board'] : $v->on_board + (int) ($data['delta'] ?? 0);
        $v = $this->service->setOnBoard($v, $count);
        return response()->json(['ok' => true, 'on_board' => $v->on_board, 'c_rem' => $v->remaining()]);
    }

//12102026 start pat (auto stops)
    public function stopAuto(Request $request, \App\Services\StopService $stops)
    {
        $d = $request->validate([
            'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180',
            'started_at' => 'required|date', 'ended_at' => 'required|date|after:started_at',
        ]);
        $tz = config('app.timezone');
        $stop = $stops->record($this->vehicle($request), $request->user()->id, (float) $d['lat'], (float) $d['lng'],
            \Carbon\Carbon::parse($d['started_at'])->setTimezone($tz), \Carbon\Carbon::parse($d['ended_at'])->setTimezone($tz));
        return response()->json(['ok' => true, 'id' => $stop->id]);
    }
//12102026 end pat

    public function stopStart(Request $request)
    {
        try {
            $stop = $this->service->startStop($this->vehicle($request), $request->user());
        } catch (OffRouteException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json(['ok' => true, 'id' => $stop->id, 'is_zero_demand' => $stop->is_zero_demand,
            'active_at_start' => $stop->active_at_start]);
    }

    public function stopEnd(Request $request)
    {
        $stop = $this->service->endStop($this->vehicle($request));
        return response()->json(['ok' => (bool) $stop, 'duration_s' => $stop?->duration_s, 'picked_up' => $stop?->picked_up_count]);
    }
}
