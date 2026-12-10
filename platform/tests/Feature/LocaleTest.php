<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\SetUiLocale;
use Tests\DatabaseTestCase;

final class LocaleTest extends DatabaseTestCase
{
    private const string CYRILLIC = '/\p{Cyrillic}/u';

    public function test_default_locale_is_serbian_latin(): void
    {
        $this->assertSame('sr', config('app.locale'));
        $this->assertSame('sr', config('app.fallback_locale'));
        $this->assertNotContains('sr-Cyrl', SetUiLocale::SUPPORTED);

        // Symfony test request po defaultu salje Accept-Language en-us; ovdje simuliramo posjetioca bez headera.
        $this->get('/', ['Accept-Language' => ''])->assertOk()->assertSee('<html lang="sr">', false);
        $this->assertSame('sr', app()->getLocale());
    }

    public function test_new_visitor_with_unsupported_language_gets_serbian_not_first_supported(): void
    {
        $this->get('/', ['Accept-Language' => 'de-DE,de;q=0.9'])->assertOk()->assertSee('<html lang="sr">', false);
    }

    public function test_serbian_cyrillic_accept_language_never_loads_cyrillic(): void
    {
        foreach (['sr-Cyrl-RS,sr;q=0.9', 'sr-Cyrl', 'sr_RS', 'sr-Latn-RS'] as $header) {
            $html = $this->get('/', ['Accept-Language' => $header])->assertOk()->assertSee('<html lang="sr">', false)->getContent();

            // Jedina cirilica na stranici je izvorni naziv makedonskog u izboru jezika.
            $this->assertDoesNotMatchRegularExpression(self::CYRILLIC, str_replace('Македонски', '', (string) $html), $header);
        }
    }

    public function test_browser_language_never_changes_the_default(): void
    {
        // Odluka vlasnika proizvoda 2026-12-10: svi servisi po defaultu na srpskom.
        foreach (['de,hr;q=0.8', 'mk-MK', 'en-US,en;q=0.9', 'bs'] as $header) {
            $this->get('/', ['Accept-Language' => $header])->assertSee('<html lang="sr">', false);
        }
    }

    public function test_choosing_serbian_persists_in_session_and_cookie(): void
    {
        $this->withSession(['ui_locale' => 'en'])->get('/')->assertSee('<html lang="en">', false);

        $this->post(route('locale.update'), ['locale' => 'sr'])
            ->assertRedirect(route('home'))
            ->assertCookie('ui_locale', 'sr');

        $this->get('/', ['Accept-Language' => 'mk'])->assertSee('<html lang="sr">', false);
    }

    public function test_cookie_is_used_when_session_is_empty_and_invalid_values_are_ignored(): void
    {
        $this->withCookie('ui_locale', 'sr-Cyrl')->get('/', ['Accept-Language' => 'mk'])
            ->assertSee('<html lang="sr">', false);
        $this->withCookie('ui_locale', 'xx')->get('/', ['Accept-Language' => ''])
            ->assertSee('<html lang="sr">', false);
    }

    public function test_cyrillic_locale_cannot_be_selected(): void
    {
        $this->post(route('locale.update'), ['locale' => 'sr-Cyrl'])->assertSessionHasErrors('locale');
    }

    public function test_filament_serbian_strings_come_from_latin_package_translations(): void
    {
        app()->setLocale('sr');

        $title = __('filament-panels::auth/pages/login.title');

        $this->assertSame('Prijava', $title);
        $this->assertDoesNotMatchRegularExpression(self::CYRILLIC, $title);
    }
}
