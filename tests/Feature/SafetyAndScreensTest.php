<?php

namespace Tests\Feature;

use App\Models\SusResponse;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SUS duplicate protection and exclusion, login limit, error pages, admin live map data, start screen count (added 15 Dec 2026). */
class SafetyAndScreensTest extends TestCase
{
    use RefreshDatabase;

    private function sus(array $extra = []): array
    {
        return array_merge(['respondent_type' => 'passenger', 'answers' => array_fill(0, 10, 3), 'device_token' => 'dev-1234567890abcdef'], $extra);
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => bcrypt('password123'), 'role' => User::ROLE_ADMIN]);
    }

    public function test_sus_counts_one_response_per_device(): void
    {
        $this->post(route('sus.store'), $this->sus())->assertRedirect(route('sus.thanks'))->assertCookie('ps_sus_done', '1');
        // same phone (device token) without the cookie: refused
        $this->post(route('sus.store'), $this->sus())->assertRedirect(route('sus'))->assertSessionHasErrors('answers');
        $this->assertSame(1, SusResponse::count());
    }

    public function test_sus_cookie_shows_already_answered(): void
    {
        $this->get(route('sus'))->assertOk()->assertSee('Strongly disagree')->assertSee('Statement 1 of 10');
        $this->withCookie('ps_sus_done', '1')->get(route('sus'))->assertOk()->assertSee('You already answered');
    }

    public function test_excluded_sus_response_is_not_counted(): void
    {
        SusResponse::create(['respondent_type' => 'passenger', 'answers' => array_fill(0, 10, 3), 'score' => 50]);
        $bad = SusResponse::create(['respondent_type' => 'passenger', 'answers' => array_fill(0, 10, 3), 'score' => 10]);
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.sus.exclude', $bad))->assertRedirect();
        $this->assertTrue($bad->fresh()->excluded);
        $this->actingAs($admin)->get(route('admin.sus'))->assertOk()->assertSee('50.0')->assertSee('Excluded')
            ->assertViewHas('overall', 50.0)->assertViewHas('n', 1);
    }

    public function test_login_is_limited_after_five_wrong_passwords(): void
    {
        User::create(['name' => 'D', 'email' => 'd@test.local', 'password' => bcrypt('password123'), 'role' => User::ROLE_DRIVER]);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => 'd@test.local', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post(route('login'), ['email' => 'd@test.local', 'password' => 'password123']);
        $this->assertGuest();
        $this->assertStringContainsString('Too many tries', session('errors')->first('email'));
    }

    public function test_error_page_is_styled(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found')->assertSee('Back to start');
    }

    public function test_logged_out_driver_returns_to_driver_screen_after_login(): void
    {
        $this->get(route('driver'))->assertRedirect(route('login'));
        $this->assertSame(route('driver'), session('url.intended'));
    }

    public function test_admin_live_data(): void
    {
        Vehicle::create(['plate' => 'ABC 123', 'capacity' => 20, 'on_board' => 4, 'lat' => 14.33, 'lng' => 120.94, 'position_at' => now()]);
        $this->actingAs($this->admin())->getJson(route('admin.live'))->assertOk()
            ->assertJsonPath('vehicles.0.plate', 'ABC 123')->assertJsonPath('vehicles.0.stale', false)->assertJsonStructure(['waiting']);
        $this->app['auth']->forgetGuards();
        $this->getJson(route('admin.live'))->assertStatus(401);   // not logged in
    }

    public function test_start_screen_shows_live_jeepneys_and_privacy_page_opens(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('on the route now');
        Vehicle::create(['plate' => 'ABC 123', 'capacity' => 20, 'lat' => 14.33, 'lng' => 120.94, 'position_at' => now()]);
        $this->get(route('home'))->assertOk()->assertSee('1 jeepney on the route now');
        $this->get(route('privacy'))->assertOk()->assertSee('Your privacy');
    }
}
