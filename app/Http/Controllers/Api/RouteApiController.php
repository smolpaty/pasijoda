<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PickupService;

class RouteApiController extends Controller
{
    /** The established route lines as polylines for the map. */
    public function show(PickupService $service)
    {
        $names = $service->lineNames();
        $lines = [];
        foreach ($service->routes() as $line => $r) {
            if ($r->isEmpty()) {
                continue;
            }
            $lines[] = [
                'line' => $line, 'name' => $names[$line] ?? ('Direction ' . $line),
                'length_m' => round($r->length(), 1),
                'points' => array_map(fn ($p) => [$p['lat'], $p['lng']], $r->points()),
            ];
        }
        return response()->json([
            'loaded' => count($lines) > 0,
            'lines' => $lines,
            'center' => config('pickup.map_center'),
            'tau_m' => $service->tau(),
        ]);
    }
}
