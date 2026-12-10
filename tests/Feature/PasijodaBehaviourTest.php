<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\StopLog;
use App\Models\WaitingIndication;
use App\Services\PickupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRoute;
use Tests\TestCase;

/**
 * Behaviour tests named after what the thesis requires. The numbers FT-01..FT-09 and S1..S5 of the paper's
 * tables are not available to the code, so each test names its rule instead (see docs/DECISIONS.md).
 * They run on an in-memory SQLite database (phpunit.xml) and never touch the real database.
 */
class PasijodaBehaviourTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRoute;

    private PickupService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = $this->buildRoute();
    }

    private function wait(float $lat, int $line = 1, string $who = 'a'): WaitingIndication
    {
        return $this->svc->setWaiting(null, $this->guest($who), $lat, self::LNG, 5.0, null, $line);
    }

    /** Run a stop from 30 s ago to 10 s ago with the given on-board changes (delta at -20 s). */
    private function stop($vehicle, float $lat, array $deltas = [], ?string $uid = null): StopLog
    {
        $stop = $this->svc->stops()->start($vehicle, null, [
            'started_at' => now()->subSeconds(30)->toIso8601String(), 'lat' => $lat, 'lng' => self::LNG, 'accuracy' => 5,
            'source' => 'auto', 'client_uid' => $uid ?? uniqid('s-'),
        ]);
        foreach ($deltas as $d) {
            $this->svc->recordOnBoard($vehicle->fresh(), $d, 'manual', uniqid('e-'), now()->subSeconds(20));
        }
        return $this->svc->stops()->end($vehicle->fresh(), ['ended_at' => now()->subSeconds(10)->toIso8601String(), 'client_uid' => $stop->client_uid]);
    }

    public function test_indication_lapses_without_the_scheduler(): void
    {
        $w = $this->wait(14.305);
        WaitingIndication::query()->update(['last_seen_at' => now()->subMinutes(6)]);
        $this->svc->expireStale();   // what every read does
        $w->refresh();
        $this->assertSame(WaitingIndication::EXPIRED, $w->status);
        $this->assertEqualsWithDelta($w->last_seen_at->copy()->addMinutes(5)->timestamp, $w->closed_at->timestamp, 2);
    }

    public function test_lapsed_indication_is_not_counted_in_the_demand_view(): void   // S5
    {
        $v = $this->vehicleAt($this->svc, 1, 14.304);
        $this->wait(14.307);
        $this->assertSame(1, $this->svc->driverState($v)['n_ahead']);
        WaitingIndication::query()->update(['last_seen_at' => now()->subMinutes(6)]);
        $this->assertSame(0, $this->svc->driverState($v->fresh())['n_ahead']);
    }

    public function test_only_the_jeepneys_own_direction_counts(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.304);
        $this->wait(14.307, 2, 'b');
        $this->assertSame(0, $this->svc->driverState($v)['n_ahead']);
        $this->wait(14.307, 1, 'c');
        $this->assertSame(1, $this->svc->driverState($v->fresh())['n_ahead']);
    }

    public function test_full_jeepney_continues_even_with_demand_ahead(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.304, 2, 2);
        $this->wait(14.307);
        $rec = $this->svc->driverState($v)['recommendation'];
        $this->assertSame('CONTINUE', $rec['action']);
        $this->assertSame('full', $rec['reason']);
    }

    public function test_demand_ahead_with_a_free_seat_means_stop(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.304);
        $this->wait(14.307);
        $this->assertSame('STOP', $this->svc->driverState($v)['recommendation']['action']);
    }

    public function test_pickup_stop_with_nobody_waiting_is_zero_demand(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.305);
        $s = $this->stop($v, 14.305, [1]);
        $this->assertSame('pickup', $s->stop_type);
        $this->assertTrue($s->is_zero_demand);
        $this->assertSame(0, (int) $s->active_at_start);
    }

    public function test_pickup_stop_with_a_waiting_passenger_is_not_zero_demand(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.305);
        $this->wait(14.305);
        WaitingIndication::query()->update(['created_at' => now()->subMinutes(2)]);
        $s = $this->stop($v, 14.305, [1]);
        $this->assertSame(1, (int) $s->active_at_start);
        $this->assertFalse($s->is_zero_demand);
    }

    public function test_dropoff_stop_is_not_counted(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.305, 18, 3);
        $s = $this->stop($v, 14.305, [-1]);
        $this->assertSame('dropoff', $s->stop_type);
        $this->assertFalse($s->is_zero_demand);
    }

    public function test_stop_without_boarding_is_not_a_pickup(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.305);
        $s = $this->stop($v, 14.305, []);
        $this->assertSame('none', $s->stop_type);
        $this->assertFalse($s->is_zero_demand);
    }

    public function test_terminal_stop_is_not_counted(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.3002);
        $s = $this->stop($v, 14.3002, [1]);
        $this->assertTrue($s->in_terminal);
        $this->assertFalse($s->is_zero_demand);
    }

    public function test_the_same_on_board_tap_sent_twice_counts_once(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.305);
        $this->svc->recordOnBoard($v, 1, 'manual', 'same-uid');
        $this->svc->recordOnBoard($v->fresh(), 1, 'manual', 'same-uid');
        $this->assertSame(1, $v->fresh()->on_board);
    }

    public function test_a_stop_sent_twice_is_logged_once(): void
    {
        $v = $this->vehicleAt($this->svc, 1, 14.305);
        $d = ['started_at' => now()->subSeconds(30)->toIso8601String(), 'lat' => 14.305, 'lng' => self::LNG, 'client_uid' => 'dup-1', 'source' => 'auto'];
        $this->svc->stops()->start($v, null, $d);
        $this->svc->stops()->start($v->fresh(), null, $d);
        $this->assertSame(1, StopLog::count());
    }

    public function test_pickup_button_closes_the_indication(): void
    {
        $w = $this->wait(14.305);
        $this->svc->passengerPickedUp(null, $this->guest('a'));
        $this->assertNotSame(WaitingIndication::ACTIVE, $w->fresh()->status);
    }

    public function test_moving_the_waiting_pin_needs_confirmation(): void
    {
        $this->wait(14.305);
        $this->expectException(\App\Exceptions\PickupException::class);   // a new spot needs the passenger's confirmation
        $this->wait(14.309);
    }

    public function test_settings_lock_blocks_changes(): void
    {
        Setting::put('settings_locked', '1');
        $this->assertTrue(Setting::locked());
        Setting::put('settings_locked', '0');
        $this->assertFalse(Setting::locked());
    }
}
