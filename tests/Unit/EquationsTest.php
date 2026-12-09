<?php

namespace Tests\Unit;

use App\Services\DemandService;
use App\Services\DisplayErrorService;
use App\Services\GeoService;
use App\Services\RecommendationService;
use App\Services\RouteService;
use App\Services\SusService;
use PHPUnit\Framework\TestCase;

/**
 * These tests reproduce the worked examples of the equations document
 * (Equations_Explanation_and_Application.docx).
 */
class EquationsTest extends TestCase
{
    /** A straight north-going route with segments of 120, 180, 150 and 200 m. */
    private function route(): RouteService
    {
        $degPerM = 180 / (M_PI * GeoService::EARTH_RADIUS_M);
        $lat = 14.3000;
        $pts = [['lat' => $lat, 'lng' => 120.95]];
        foreach ([120, 180, 150, 200] as $len) {
            $lat += $len * $degPerM;
            $pts[] = ['lat' => $lat, 'lng' => 120.95];
        }
        return new RouteService($pts);
    }

    /** Point at distance $m meters from the route start, going north. */
    private function at(float $m): array
    {
        return [14.3000 + $m * 180 / (M_PI * GeoService::EARTH_RADIUS_M), 120.95];
    }

    public function testHaversineExample139m(): void
    {
        $d = GeoService::haversine(14.3000, 120.9500, 14.3009, 120.9509);
        $this->assertEqualsWithDelta(139.35, $d, 0.1);
    }

    public function testCumulativeSegmentLengths(): void
    {
        $cum = $this->route()->cumulative();
        $this->assertEqualsWithDelta(0, $cum[0], 0.01);
        $this->assertEqualsWithDelta(120, $cum[1], 0.01);
        $this->assertEqualsWithDelta(300, $cum[2], 0.01);
        $this->assertEqualsWithDelta(450, $cum[3], 0.01);
        $this->assertEqualsWithDelta(650, $cum[4], 0.01);
    }

    public function testRoutePositions(): void
    {
        $r = $this->route();
        foreach ([70, 210, 360, 500] as $expected) {
            [$lat, $lng] = $this->at($expected);
            $m = $r->position($lat, $lng, 30);
            $this->assertNotNull($m);
            $this->assertEqualsWithDelta($expected, $m['s'], 0.5);
        }
    }

    public function testPointOffRouteIsRejected(): void
    {
        $r = $this->route();
        // about 100 m east of the route
        $this->assertNull($r->position(14.3003, 120.9509, 30));
        $this->assertNotNull($r->position(14.3003, 120.9509, 200));
    }

    public function testRouteDistance(): void
    {
        $this->assertEqualsWithDelta(150, RouteService::distanceAhead(210, 360), 0.001);
        $this->assertEqualsWithDelta(290, RouteService::distanceAhead(210, 500), 0.001);
        $this->assertNull(RouteService::distanceAhead(210, 70)); // behind the jeepney
    }

    public function testDisplayErrorBound(): void
    {
        $v = DisplayErrorService::kmhToMs(20);
        $this->assertEqualsWithDelta(71.67, DisplayErrorService::bound(5, $v, 10 + 2), 0.01);
        $this->assertEqualsWithDelta(15.1, DisplayErrorService::maxInterval(100, 5, $v, 2), 0.01);
    }

    public function testWaitingPassengersAhead(): void
    {
        $w = [['s' => 70], ['s' => 360], ['s' => 500]];
        $this->assertSame(2, DemandService::nAhead($w, 210));
        $this->assertSame(360, DemandService::nearestAhead($w, 210)['s']);
        $this->assertSame(1, DemandService::nAhead($w, 210, 200)); // lookahead window 200 m
        $this->assertSame(0, DemandService::nAhead([], 210));
    }

    public function testStopRule(): void
    {
        $stop = RecommendationService::decide(2, 18, 12, 150.0);
        $this->assertSame('STOP', $stop['action']);
        $this->assertSame(6, $stop['c_rem']);
        $this->assertEqualsWithDelta(150, $stop['distance_m'], 0.001);

        $full = RecommendationService::decide(2, 18, 18, 150.0);
        $this->assertSame('CONTINUE', $full['action']);
        $this->assertSame('full', $full['reason']);

        $none = RecommendationService::decide(0, 18, 12);
        $this->assertSame('CONTINUE', $none['action']);
        $this->assertSame('no_demand', $none['reason']);
    }

    public function testSusScore(): void
    {
        $this->assertEqualsWithDelta(85.0, SusService::score([4, 2, 5, 1, 4, 2, 5, 2, 4, 1]), 0.001);
        $this->assertEqualsWithDelta(75.0, SusService::mean([85, 72.5, 67.5]), 0.001);
    }

    public function test_sus_label_against_benchmark_68(): void
    {
        $this->assertSame('below', SusService::label(67, 68));
        $this->assertSame('at', SusService::label(68, 68));
        $this->assertSame('above', SusService::label(69, 68));
    }

    //12102026 start pat (direction)
    public function test_direction_follows_movement_on_a_shared_road(): void
    {
        $out = $this->route();
        $routes = [1 => $out, 2 => new RouteService(array_reverse($out->points()))];
        $a = $out->points()[1];
        $b = $out->points()[2];

        $north = \App\Services\LineService::forVehicle($routes, $b['lat'], $b['lng'], 30, [$a['lat'], $a['lng']], 2);
        $south = \App\Services\LineService::forVehicle($routes, $a['lat'], $a['lng'], 30, [$b['lat'], $b['lng']], 1);

        $this->assertSame(1, $north);
        $this->assertSame(2, $south);
    }
    //12102026 end pat

    //12102026 start pat (auto stops)
    public function test_stop_type_from_boarding_events(): void
    {
        $this->assertSame('pickup', \App\Services\StopService::type([-2, 1]));
        $this->assertSame('dropoff', \App\Services\StopService::type([-1]));
        $this->assertSame('none', \App\Services\StopService::type([]));
    }
    //12102026 end pat
}
