<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tagalog switch for the commuter and driver screens, and the fresh-token endpoint used after a 419 (added 15 Dec 2026). */
class LanguageAndSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_is_the_default(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('<html lang="en">', false)
            ->assertSee('Who are you?')->assertDontSee('window.PS_LANG', false);
    }

    public function test_lang_route_sets_cookie_and_tagalog_is_used(): void
    {
        $this->from(route('home'))->get(route('lang', 'fil'))->assertRedirect(route('home'))->assertCookie('ps_lang', 'fil');

        $this->withCookie('ps_lang', 'fil')->get(route('home'))->assertOk()
            ->assertSee('<html lang="fil">', false)->assertSee('Sino ka?')->assertSee('window.PS_LANG', false);
        $this->withCookie('ps_lang', 'fil')->get(route('passenger'))->assertOk()->assertSee('Naghihintay ako dito');
    }

    public function test_unknown_language_is_rejected(): void
    {
        $this->get('/lang/xx')->assertNotFound();
    }

    public function test_dictionary_is_valid_json(): void
    {
        $d = json_decode(file_get_contents(lang_path('fil.json')), true);
        $this->assertIsArray($d);
        $this->assertArrayHasKey('I am waiting here', $d);
    }

    public function test_csrf_endpoint_returns_the_session_token(): void
    {
        $r = $this->getJson(route('api.csrf'))->assertOk()->assertJsonStructure(['token']);
        $this->assertSame(session()->token(), $r->json('token'));
    }
}
