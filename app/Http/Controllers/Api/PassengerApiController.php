<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OffRouteException;
use App\Exceptions\PickupException;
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

    /** Jeepney distance display data (and the suggested direction). */
    public function state(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        $lat = $request->filled('lat') ? (float) $request->query('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : null;
        $line = $request->filled('line') ? (int) $request->query('line') : null;
        return response()->json($this->service->passengerState($user, $guest, $lat, $lng, $line));
    }

    /** "I am waiting here": create the indication, or move the pin (after the passenger confirms). */
    public function store(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'client_time' => 'nullable|date',
            'line' => 'nullable|integer|in:1,2',
            'confirm_move' => 'nullable|boolean',
        ]);

        try {
            $ind = $this->service->setWaiting($user, $guest, (float) $data['lat'], (float) $data['lng'],
                isset($data['accuracy']) ? (float) $data['accuracy'] : null, $data['client_time'] ?? null,
                isset($data['line']) ? (int) $data['line'] : null, (bool) ($data['confirm_move'] ?? false));
        } catch (OffRouteException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => 'off_route'], 422);
        } catch (PickupException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode] + $e->extra, $e->status);
        }

        return response()->json(['ok' => true, 'id' => $ind->id, 'route_pos_m' => $ind->route_pos_m, 'line' => (int) $ind->line]);
    }

    /** Position report(s) while waiting: keeps the indication active and feeds pickup detection. */
    public function heartbeat(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        $data = $request->validate([
            'lat' => 'required_without:fixes|numeric|between:-90,90',
            'lng' => 'required_without:fixes|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'client_time' => 'nullable|date',
            'fixes' => 'required_without:lat|array|max:200',
            'fixes.*.lat' => 'required|numeric|between:-90,90',
            'fixes.*.lng' => 'required|numeric|between:-180,180',
            'fixes.*.accuracy' => 'nullable|numeric|min:0',
            'fixes.*.t' => 'nullable',
        ]);
        $fixes = $data['fixes'] ?? [['lat' => $data['lat'], 'lng' => $data['lng'], 'accuracy' => $data['accuracy'] ?? null, 't' => $data['client_time'] ?? null]];
        return response()->json(['ok' => true] + $this->service->heartbeat($user, $guest, $fixes));
    }

    public function destroy(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        return response()->json(['ok' => true, 'cancelled' => $this->service->cancelWaiting($user, $guest)]);
    }

    /** "I was picked up" (backup signal) or "Yes, I boarded". */
    public function pickedUp(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        return response()->json($this->service->passengerPickedUp($user, $guest));
    }

    /** "No, I am still waiting". */
    public function stillWaiting(Request $request)
    {
        [$user, $guest] = $this->owner($request);
        $this->service->dismissBoardPrompt($user, $guest);
        return response()->json(['ok' => true]);
    }
}
