<?php

namespace Tests\Concerns;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\PickupService;

/** A straight test road: line 1 runs north along lng 120.95 (about 1.1 km), line 2 is the same road reversed. */
trait BuildsRoute
{
    protected const LNG = 120.95;

    protected function buildRoute(): PickupService
    {
        $pts = [];
        for ($i = 0; $i <= 20; $i++) {
            $pts[] = ['lat' => 14.3000 + $i * 0.0005, 'lng' => self::LNG];
        }
        AdminController::storeLines([1 => $pts, 2 => array_reverse($pts)]);
        Setting::flush();
        $svc = app(PickupService::class);
        $svc->forgetRoute();
        return $svc;
    }

    /** A jeepney placed on a line at a latitude, as if its GPS had just been processed. */
    protected function vehicleAt(PickupService $svc, int $line, float $lat, int $capacity = 18, int $onBoard = 0): Vehicle
    {
        $s = $svc->route($line)->position($lat, self::LNG)['s'];
        return Vehicle::create([
            'plate' => 'T-' . uniqid(), 'capacity' => $capacity, 'on_board' => $onBoard,
            'lat' => $lat, 'lng' => self::LNG, 'accuracy_m' => 5, 'route_pos_m' => $s,
            'line' => $line, 'on_route' => true, 'position_at' => now(),
        ]);
    }

    protected function guest(string $n = 'a'): string
    {
        return 'guest-' . str_repeat($n, 16);
    }
}
