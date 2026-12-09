<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OffRouteException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PickupService;
use Illuminate\Http\Request;

class PassengerApiController extends Controller
{
    public function __construct(private PickupService $service)
    {
    }

    /**
     * Who is the passenger? A logged-in passenger account, or a guest identified by
     * the random token the browser keeps (header X-Guest-Token).
     *
     * @return array{0: ?User, 1: ?string}
     */
    private function owner(Request $request): array
    {
        $user = $request->user();
        if ($user && $user->role === User::ROLE_PASSENGER) {
            return [$user, null];
        }
        $guest = $request->header('X-Guest-Token');
        abort_unless(is_string($guest) && preg_match('/^[A-Za-z0-9-]{16,64}$/', $guest), 422, 'Missing guest token.');
        return [null, $guest];
    }

    /** Jeepney distance display data. */
    public function state(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        $lat = $request->filled('lat') ? (float) $request->query('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : null;
        //12102026 start pat (lines)
        $line = $request->filled('line') ? (int) $request->query('line') : null;
        return response()->json($this->service->passengerState($user, $guest, $lat, $lng, $line));
//12102026 end pat
    }

    /** Waiting indication: create, or refresh the heartbeat/position. */
    public function store(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'client_time' => 'nullable|date',
//12102026 start pat (lines)
            'line' => 'nullable|integer|in:1,2',
            'move' => 'nullable|boolean',
//12102026 end pat
        ]);

        try {
            $ind = $this->service->setWaiting($user, $guest, (float) $data['lat'], (float) $data['lng'],
                isset($data['accuracy']) ? (float) $data['accuracy'] : null, $data['client_time'] ?? null,
//12102026 start pat (lines)
                isset($data['line']) ? (int) $data['line'] : null, (bool) ($data['move'] ?? false));
//12102026 end pat
        } catch (OffRouteException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => 'off_route'], 422);
        }

        return response()->json(['ok' => true, 'id' => $ind->id, 'route_pos_m' => $ind->route_pos_m, 'needs_move' => $ind->needsMove]);
    }

    public function destroy(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        return response()->json(['ok' => true, 'cancelled' => $this->service->cancelWaiting($user, $guest)]);
    }
}
