<?php

namespace Tests\Unit;

use App\Services\DemandService;
use App\Services\DirectionService;
use App\Services\RouteService;
use PHPUnit\Framework\TestCase;

class DirectionAndRouteTest extends TestCase
{
    public function test_a_single_matching_line_is_the_direction(): void
    {
        $this->assertSame(2, DirectionService::decide([2 => ['s' => 100]], [], null, 15));
    }

    public function test_the_line_where_position_increases_wins(): void
    {
        $history = [
            ['t' => 0, 'c' => [1 => 100.0, 2 => 900.0]],
            ['t' => 10, 'c' => [1 => 140.0, 2 => 860.0]],
        ];
        $this->assertSame(1, DirectionService::decide([1 => ['s' => 140.0], 2 => ['s' => 860.0]], $history, null, 15));
    }

    public function test_standing_still_keeps_the_last_line(): void
    {
        $history = [['t' => 0, 'c' => [1 => 100.0, 2 => 900.0]], ['t' => 10, 'c' => [1 => 101.0, 2 => 899.0]]];
        $this->assertSame(2, DirectionService::decide([1 => ['s' => 101.0], 2 => ['s' => 899.0]], $history, 2, 15));
        $this->assertNull(DirectionService::decide([1 => ['s' => 101.0], 2 => ['s' => 899.0]], $history, null, 15));
    }

    public function test_loop_splits_at_its_turnaround(): void
    {
        $pts = [];
        for ($i = 0; $i <= 10; $i++) {
            $pts[] = ['lat' => 14.30 + $i * 0.001, 'lng' => 120.95];
        }
        for ($i = 9; $i >= 0; $i--) {
            $pts[] = ['lat' => 14.30 + $i * 0.001, 'lng' => 120.9501];
        }
        [$a, $b, $k] = RouteService::splitAtTurnaround($pts);
        $this->assertSame(10, $k);
        $this->assertEqualsWithDelta(14.31, $a[count($a) - 1]['lat'], 1e-9);
        $this->assertEqualsWithDelta(14.31, $b[0]['lat'], 1e-9);
        $this->assertSame(count($pts) + 1, count($a) + count($b));   // the turnaround point is in both halves
    }

    public function test_demand_counts_only_the_given_line(): void
    {
        $w = [['s' => 300, 'line' => 1], ['s' => 400, 'line' => 2], ['s' => 500, 'line' => 1]];
        $this->assertSame(2, DemandService::nAhead($w, 200, 0, 1));
        $this->assertSame(1, DemandService::nAhead($w, 200, 0, 2));
        $this->assertSame(3, DemandService::nAhead($w, 200));
    }
}
