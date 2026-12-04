<?php

namespace Database\Seeders;

use App\Models\RoutePoint;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RouteService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Administrator (change the password after the first login).
        User::updateOrCreate(['email' => 'admin@pasijoda.test'], [
            'name' => 'Administrator', 'password' => Hash::make('password'), 'role' => User::ROLE_ADMIN,
        ]);

        // A sample jeepney and driver so the driver screen can be tried.
        $vehicle = Vehicle::firstOrCreate(['plate' => 'PASIJODA-001'], ['name' => 'Sample jeepney', 'capacity' => 18]);
        User::updateOrCreate(['email' => 'driver@pasijoda.test'], [
            'name' => 'Sample Driver', 'password' => Hash::make('password'),
            'role' => User::ROLE_DRIVER, 'vehicle_id' => $vehicle->id,
        ]);

        // PLACEHOLDER route so the app can be tried. It is NOT the real
        // Dasmarinas Bayan-Paliparan route: import the real one on Admin > Route.
        if (RoutePoint::count() === 0) {
            $points = [
                ['lat' => 14.3294, 'lng' => 120.9367],
                ['lat' => 14.3260, 'lng' => 120.9440],
                ['lat' => 14.3225, 'lng' => 120.9510],
                ['lat' => 14.3190, 'lng' => 120.9585],
                ['lat' => 14.3150, 'lng' => 120.9660],
                ['lat' => 14.3105, 'lng' => 120.9735],
                ['lat' => 14.3060, 'lng' => 120.9805],
            ];
            $cum = (new RouteService($points))->cumulative();
            foreach ($points as $i => $p) {
                RoutePoint::create(['seq' => $i, 'lat' => $p['lat'], 'lng' => $p['lng'], 'cum_m' => round($cum[$i], 2)]);
            }
        }
    }
}
