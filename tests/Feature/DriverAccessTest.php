<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Driver approval, shared plates and jeepney deletion (added 15 Dec 2026). In-memory SQLite, no real data. */
class DriverAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => bcrypt('password123'), 'role' => User::ROLE_ADMIN]);
    }

    private function register(string $email, string $plate): User
    {
        $this->post('/register', [
            'role' => 'driver', 'name' => 'Driver ' . $email, 'email' => $email, 'plate' => $plate,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('driver'));
        auth()->logout();
        return User::where('email', $email)->firstOrFail();
    }

    public function test_self_registered_driver_starts_unapproved_and_cannot_send_data(): void
    {
        $d = $this->register('d1@test.local', 'abc 1234');
        $this->assertFalse($d->approved);
        $this->assertNotNull($d->vehicle_id);
        $this->actingAs($d)->getJson('/api/driver/state')->assertStatus(403);
        $this->actingAs($d)->postJson('/api/driver/position', ['lat' => 14.3, 'lng' => 120.9])->assertStatus(403);
    }

    public function test_passenger_registration_is_approved_at_once(): void
    {
        $this->post('/register', ['role' => 'passenger', 'name' => 'P', 'email' => 'p@test.local',
            'password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect(route('passenger'));
        $this->assertTrue(User::where('email', 'p@test.local')->first()->approved);
    }

    public function test_admin_approval_lets_the_driver_in(): void
    {
        $d = $this->register('d2@test.local', 'XYZ 789');
        $this->actingAs($this->admin())->post(route('admin.drivers.approve', $d))->assertSessionHas('status');
        $this->assertTrue($d->fresh()->approved);
        $this->actingAs($d->fresh())->getJson('/api/driver/state')->assertOk();
    }

    public function test_approval_needs_a_jeepney(): void
    {
        $d = User::create(['name' => 'No jeep', 'email' => 'n@test.local', 'password' => bcrypt('password123'),
            'role' => User::ROLE_DRIVER, 'approved' => false]);
        $this->actingAs($this->admin())->post(route('admin.drivers.approve', $d))->assertSessionHasErrors('vehicle_id');
        $this->assertFalse($d->fresh()->approved);
    }

    public function test_only_an_admin_can_approve(): void
    {
        $d = $this->register('d3@test.local', 'AAA 111');
        $this->actingAs($d->fresh())->post(route('admin.drivers.approve', $d))->assertStatus(403);
        $this->assertFalse($d->fresh()->approved);
    }

    public function test_changing_jeepney_needs_approval_again_but_saving_the_same_one_does_not(): void
    {
        $d = $this->register('d4@test.local', 'BBB 222');
        $d->update(['approved' => true]);
        $this->actingAs($d->fresh())->post(route('account.vehicle'), ['plate' => 'bbb-222'])->assertSessionHas('status');
        $this->assertTrue($d->fresh()->approved, 'same plate in another spelling is the same jeepney');
        $this->actingAs($d->fresh())->post(route('account.vehicle'), ['plate' => 'CCC 333'])->assertSessionHas('status');
        $this->assertFalse($d->fresh()->approved);
    }

    public function test_same_plate_in_any_spelling_is_one_jeepney_and_the_admin_sees_the_warning(): void
    {
        $a = $this->register('s1@test.local', 'dup 100');
        $b = $this->register('s2@test.local', 'DUP-100');
        $this->assertSame($a->vehicle_id, $b->vehicle_id);
        $this->assertSame(1, Vehicle::where('plate', 'like', '%DUP%')->count());
        $this->actingAs($this->admin())->get(route('admin.drivers'))->assertOk()->assertSee('Same jeepney');
    }

    public function test_jeepney_with_study_data_cannot_be_deleted(): void
    {
        $v = Vehicle::create(['plate' => 'KEEP 1']);
        DB::table('stop_logs')->insert(['vehicle_id' => $v->id, 'lat' => 14.3, 'lng' => 120.9, 'route_pos_m' => 10,
            'started_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->admin())->delete(route('admin.vehicles.destroy', $v))->assertSessionHasErrors('vehicle');
        $this->assertNotNull(Vehicle::find($v->id));
        $this->assertSame(1, DB::table('stop_logs')->count());
    }

    public function test_empty_jeepney_can_be_deleted_and_its_drivers_are_unassigned(): void
    {
        $v = Vehicle::create(['plate' => 'GONE 1']);
        $d = User::create(['name' => 'D', 'email' => 'g@test.local', 'password' => bcrypt('password123'),
            'role' => User::ROLE_DRIVER, 'vehicle_id' => $v->id, 'approved' => true]);
        $this->actingAs($this->admin())->delete(route('admin.vehicles.destroy', $v))->assertSessionHas('status');
        $this->assertNull(Vehicle::find($v->id));
        $this->assertNull($d->fresh()->vehicle_id);
    }

    public function test_driver_page_shows_the_waiting_message_until_approved(): void
    {
        $d = $this->register('w@test.local', 'WWW 1');
        $this->actingAs($d->fresh())->get(route('driver'))->assertOk()->assertSee('waiting for admin approval', false);
    }
}
