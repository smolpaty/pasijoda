<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** English only, night mode on every screen, the privacy numbers, and the fresh-token endpoint used after a 419. */
class ScreensAndSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_app_is_english_only(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('<html lang="en">', false)->assertSee('Who are you?')->assertDontSee('Tagalog');
        $this->get('/lang/fil')->assertNotFound();
    }

    public function test_night_mode_is_on_admin_pages_too(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'a@a.test', 'password' => 'x', 'role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('ps_night_choice', false)->assertSee('btn-theme', false);
    }

    public function test_privacy_page_follows_the_settings(): void
    {
        Setting::create(['name' => 'guest_retention_days', 'value' => '45']);
        Setting::create(['name' => 'activity_window_min', 'value' => '7']);
        Setting::flush();
        $this->get(route('privacy'))->assertOk()->assertSee('after 45 days')->assertSee('up to 7 minutes');
        Setting::flush();
    }

    public function test_csrf_endpoint_returns_the_session_token(): void
    {
        $r = $this->getJson(route('api.csrf'))->assertOk()->assertJsonStructure(['token']);
        $this->assertSame(session()->token(), $r->json('token'));
    }
}
