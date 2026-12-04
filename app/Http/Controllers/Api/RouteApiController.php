<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PickupService;

class RouteApiController extends Controller
{
    /** The established route as a polyline for the map. */
    public function show(PickupService $service)
    {
        $route = $service->route();
        return response()->json([
            'loaded' => !$route->isEmpty(),
            'length_m' => round($route->length(), 1),
            'points' => array_map(fn ($p) => [$p['lat'], $p['lng']], $route->points()),
            'center' => config('pickup.map_center'),
            'tau_m' => $service->tau(),
        ]);
    }
}
