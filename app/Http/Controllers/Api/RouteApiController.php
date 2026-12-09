<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PickupService;

class RouteApiController extends Controller
{
    /** The established route as a polyline for the map. */
    public function show(PickupService $service)
    {
//12102026 start pat (lines)
        $lines = [];
        foreach ($service->routes() as $n => $route) {
            $lines[] = ['line' => $n, 'name' => config('pickup.line_names.' . $n),
                'points' => array_map(fn ($p) => [$p['lat'], $p['lng']], $route->points())];
        }
        return response()->json([
            'loaded' => (bool) $lines,
            'lines' => $lines,
            'center' => config('pickup.map_center'),
            'tau_m' => $service->tau(),
        ]);
//12102026 end pat
    }
}
