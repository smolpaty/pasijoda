<?php

namespace Database\Seeders;

use App\Models\RoutePoint;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RouteService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Accounts are only created when missing. The password comes from SEED_PASSWORD in .env,
        // or is generated and printed once. Existing accounts keep their password.
        $password = env('SEED_PASSWORD') ?: Str::random(12);
        $created = [];

        if (!User::where('email', 'admin@pasijoda.test')->exists()) {
            User::create(['email' => 'admin@pasijoda.test', 'name' => 'Administrator', 'password' => Hash::make($password), 'role' => User::ROLE_ADMIN]);
            $created[] = 'admin@pasijoda.test';
        }

        // A sample jeepney and driver so the driver screen can be tried.
        $vehicle = Vehicle::firstOrCreate(['plate' => 'PASIJODA-001'], ['name' => 'Sample jeepney', 'capacity' => 18]);
        if (!User::where('email', 'driver@pasijoda.test')->exists()) {
            User::create(['email' => 'driver@pasijoda.test', 'name' => 'Sample Driver', 'password' => Hash::make($password),
                'role' => User::ROLE_DRIVER, 'vehicle_id' => $vehicle->id]);
            $created[] = 'driver@pasijoda.test';
        }
        if (!User::where('email', 'passenger@pasijoda.test')->exists()) {
            User::create(['email' => 'passenger@pasijoda.test', 'name' => 'Sample Passenger', 'password' => Hash::make($password), 'role' => User::ROLE_PASSENGER]);
            $created[] = 'passenger@pasijoda.test';
        }
        if ($created && $this->command) {
            $this->command->warn('Created ' . implode(', ', $created) . ' with password: ' . $password . '  (change it after the first login)');
        }

        // The Dasmarinas Bayan-Paliparan route, one line per direction, as [lat, lng] points in travel order.
        // Only loaded into an empty table, so a route imported on Admin > Route is kept.
        if (RoutePoint::count() === 0) {
            $lines = json_decode(file_get_contents(database_path('seeders/data/route.json')), true, 512, JSON_THROW_ON_ERROR);
            foreach ($lines as $line => $coords) {
                $points = array_map(fn ($c) => ['lat' => $c[0], 'lng' => $c[1]], $coords);
                $cum = (new RouteService($points))->cumulative();
                foreach ($points as $i => $p) {
                    RoutePoint::create(['line' => (int) $line, 'seq' => $i, 'lat' => $p['lat'], 'lng' => $p['lng'], 'cum_m' => round($cum[$i], 2)]);
                }
            }
        }
    }
}
