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
        $user = $request->user();
        abort_unless($user->approved, 403, 'Your account is waiting for admin approval.');   //15122026 ai
        $vehicle = $user->vehicle;
        abort_unless($vehicle, 422, 'No jeepney is assigned to your account. Enter your plate number under Account, or ask the admin.');
        return $vehicle;
    }

    /** Passenger-demand view and stop recommendation. */
    public function state(Request $request)
    {
        return response()->json($this->service->driverState($this->vehicle($request)->fresh()));
    }

    /** Jeepney positions: one fix (lat, lng) or a batch (`fixes`), each with its own time. */
    public function position(Request $request)
    {
        $data = $request->validate([
            'lat' => 'required_without:fixes|numeric|between:-90,90',
            'lng' => 'required_without:fixes|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'fixes' => 'required_without:lat|array|max:200',
            'fixes.*.lat' => 'required|numeric|between:-90,90',
            'fixes.*.lng' => 'required|numeric|between:-180,180',
            'fixes.*.accuracy' => 'nullable|numeric|min:0',
            'fixes.*.speed' => 'nullable|numeric',
            'fixes.*.t' => 'nullable',
        ]);
        $fixes = $data['fixes'] ?? [['lat' => $data['lat'], 'lng' => $data['lng'], 'accuracy' => $data['accuracy'] ?? null]];
        $res = $this->service->updateVehiclePosition($this->vehicle($request), $fixes);
        return response()->json(['ok' => true] + $res);
    }

    /** Passengers on board, entered by the driver. Send `on_board` or `delta`. Retries with the same client_uid count once. */
    public function onBoard(Request $request)
    {
        $data = $request->validate([
            'on_board' => 'nullable|integer|min:0', 'delta' => 'nullable|integer|between:-50,50',
            'client_uid' => 'nullable|string|max:64', 'client_time' => 'nullable|date',
        ]);
        $v = $this->vehicle($request);
        $uid = $data['client_uid'] ?? null;
        $time = $data['client_time'] ?? null;
        $v = isset($data['on_board'])
            ? $this->service->setOnBoard($v, (int) $data['on_board'], $uid, $time)
            : $this->service->driverOnBoard($v, (int) ($data['delta'] ?? 0), $uid, $time);
        return response()->json(['ok' => true, 'on_board' => $v->on_board, 'c_rem' => $v->remaining()]);
    }

    /** Undo a wrong entry, usually an automatic +1. Does not reopen the passenger's indication. */
    public function onBoardUndo(Request $request)
    {
        $data = $request->validate(['event_id' => 'required|integer']);
        $v = $this->vehicle($request);
        $ev = $this->service->undoOnBoard($v, (int) $data['event_id']);
        $v->refresh();
        return response()->json(['ok' => (bool) $ev, 'on_board' => $v->on_board, 'c_rem' => $v->remaining()]);
    }

    public function stopStart(Request $request)
    {
        $data = $request->validate([
            'started_at' => 'nullable|date', 'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0', 'source' => 'nullable|in:auto,manual',
            'client_uid' => 'nullable|string|max:64', 'rec_shown' => 'nullable|string|max:12',
        ]);
        try {
            $stop = $this->service->stops()->start($this->vehicle($request), $request->user(), $data);
        } catch (OffRouteException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => 'off_route'], 422);
        }
        return response()->json(['ok' => true, 'id' => $stop->id, 'is_zero_demand' => $stop->is_zero_demand,
            'active_at_start' => $stop->active_at_start, 'in_terminal' => $stop->in_terminal]);
    }

    public function stopEnd(Request $request)
    {
        $data = $request->validate(['ended_at' => 'nullable|date', 'client_uid' => 'nullable|string|max:64']);
        $stop = $this->service->stops()->end($this->vehicle($request), $data);
        return response()->json(['ok' => (bool) $stop, 'duration_s' => $stop?->duration_s, 'picked_up' => $stop?->picked_up_count,
            'type' => $stop?->stop_type, 'zero_demand' => $stop?->is_zero_demand]);
    }
}
