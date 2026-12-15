<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard "Needs you", row highlight after Approve, errors shown once under their fields (added 15 Dec 2026). */
class UiPolishTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => bcrypt('password123'), 'role' => User::ROLE_ADMIN]);
    }

    private function pendingDriver(): User
    {
        $v = Vehicle::findOrCreateByPlate('XYZ 987');
        return User::create(['name' => 'Pending Pete', 'email' => 'p@test.local', 'password' => bcrypt('password123'),
            'role' => User::ROLE_DRIVER, 'vehicle_id' => $v->id, 'approved' => false]);
    }

    public function test_dashboard_lists_pending_drivers_and_missing_route(): void
    {
        $this->pendingDriver();
        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Needs you')->assertSee('waiting for approval')->assertSee('No route is loaded');
    }

    public function test_dashboard_has_no_needs_you_card_when_nothing_is_pending(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->assertDontSee('waiting for approval');
    }

    public function test_approve_flags_the_row_to_flash_once(): void
    {
        $d = $this->pendingDriver();
        $this->actingAs($this->admin())->post(route('admin.drivers.approve', $d))->assertSessionHas('hl', $d->id);
    }

    public function test_login_error_is_shown_once_under_the_field(): void
    {
        $html = $this->from('/login')->followingRedirects()->post('/login', ['email' => 'x@test.local', 'password' => 'nope-nope'])->getContent();
        $this->assertSame(1, substr_count($html, 'These credentials do not match our records.'));
        $this->assertStringContainsString('field-err', $html);
    }
}
