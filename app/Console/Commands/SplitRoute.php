<?php

namespace App\Console\Commands;

use App\Models\RoutePoint;
use App\Services\RouteService;
use App\Http\Controllers\Admin\AdminController;
use Illuminate\Console\Command;

class SplitRoute extends Command
{
    protected $signature = 'pickup:split-route {--dry : only show the turnaround, change nothing}';
    protected $description = 'Split the single imported route loop (line 1) into two lines at its turnaround';

    public function handle(): int
    {
        if (RoutePoint::where('line', 2)->exists()) {
            $this->error('Line 2 already exists. Nothing to split.');
            return self::FAILURE;
        }
        $points = RoutePoint::where('line', 1)->orderBy('seq')->get(['lat', 'lng'])->map(fn ($p) => ['lat' => $p->lat, 'lng' => $p->lng])->all();
        if (count($points) < 3) {
            $this->error('No loop to split.');
            return self::FAILURE;
        }
        [$a, $b, $k] = RouteService::splitAtTurnaround($points);
        $ta = $points[$k];
        $this->info(sprintf('Turnaround at point %d of %d: %.7f, %.7f', $k, count($points) - 1, $ta['lat'], $ta['lng']));
        $this->line(sprintf('Line 1: %d points, line 2: %d points.', count($a), count($b)));
        if ($this->option('dry')) {
            return self::SUCCESS;
        }
        AdminController::storeLines([1 => $a, 2 => $b]);
        $this->info('Route split into two lines.');
        return self::SUCCESS;
    }
}
