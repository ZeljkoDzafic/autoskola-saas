<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\DataRequestMail;
use App\Models\Organization;
use App\Support\Legal\LegalPages;
use App\Support\Legal\Subprocessors;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\DatabaseTestCase;

final class LegalPagesTest extends DatabaseTestCase
{
    private const LOCALES = ['sr', 'bs', 'hr', 'sl', 'mk', 'en'];

    /** @return array<string, array{string, string}> */
    public static function pages(): array
    {
        $out = [];
        foreach (self::LOCALES as $locale) {
            foreach (LegalPages::PATHS as $key => $path) {
                $out["{$locale} {$key}"] = [$locale, $path];
            }
        }

        return $out;
    }

    #[Test]
    #[DataProvider('pages')]
    public function every_page_renders_in_every_locale(string $locale, string $path): void
    {
        $response = $this->withSession(['ui_locale' => $locale])->get("/{$path}")->assertOk();
        $html = (string) $response->getContent();

        $response->assertSee('<html lang="'.$locale.'">', false);
        $this->assertStringNotContainsString('legal.pages', $html, 'missing translation key');
        $this->assertStringNotContainsString('legal.sub.', $html, 'missing translation key');
        $this->assertStringNotContainsString('legal.cookies.', $html, 'missing translation key');
        $this->assertStringContainsString('rel="canonical"', $html);
    }

    #[Test]
    public function draft_banner_and_noindex_while_not_reviewed(): void
    {
        config(['legal.reviewed' => false]);

        foreach (LegalPages::PATHS as $path) {
            $html = (string) $this->get("/{$path}")->assertOk()->getContent();
            $this->assertStringContainsString('data-legal-draft-banner', $html);
            $this->assertStringContainsString('Nacrt dokumenta, nije pravno pregledan', $html);
            $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
        }
    }

    #[Test]
    public function banner_and_noindex_disappear_when_reviewed(): void
    {
        config(['legal.reviewed' => true]);

        foreach (LegalPages::PATHS as $path) {
            $html = (string) $this->get("/{$path}")->assertOk()->getContent();
            $this->assertStringNotContainsString('data-legal-draft-banner', $html);
            $this->assertStringNotContainsString('noindex', $html);
        }
    }

    #[Test]
    public function lawyer_clauses_carry_the_visible_pending_tag(): void
    {
        foreach (['terms', 'privacy', 'dpa'] as $key) {
            $this->get('/'.LegalPages::PATHS[$key])->assertSee('[ČEKA PRAVNI PREGLED]', false);
        }
    }

    #[Test]
    public function all_locales_have_the_same_keys(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(trans('legal', [], $l)));
        $base = $keys('sr');
        foreach (self::LOCALES as $locale) {
            $this->assertSame($base, $keys($locale), "keys differ in {$locale}");
        }
    }

    #[Test]
    public function legal_links_are_in_the_footer_of_public_pages(): void
    {
        foreach (['/', '/skole', '/demo-test', '/zahtjev-za-podatke/izvoz'] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            foreach (['uslovi-koristenja', 'politika-privatnosti', 'politika-kolacica'] as $path) {
                $this->assertStringContainsString("/{$path}", $html, "{$url} lacks link to {$path}");
            }
        }
    }

    #[Test]
    public function processor_list_reflects_configuration(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp-relay.brevo.com',
            'messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'x'],
            'messaging.channels.viber' => ['enabled' => false, 'auth_token' => 'x'],
            'messaging.channels.sms' => ['enabled' => true, 'api_key' => null, 'base_url' => null],
            'payments.monri.enabled' => false,
            'fiscalization.jurisdictions.rs.enabled' => false,
        ]);

        $keys = array_column(Subprocessors::active(), 'key');
        $this->assertContains('brevo', $keys);
        $this->assertContains('telegram', $keys);
        $this->assertNotContains('viber', $keys, 'disabled channel listed');
        $this->assertNotContains('infobip', $keys, 'sms without keys listed');
        $this->assertNotContains('monri', $keys);
        $this->assertNotContains('fiscal_serbia', $keys);

        $this->get('/obrada-podataka')->assertSee('data-processor="brevo"', false)->assertSee('data-processor="telegram"', false)
            ->assertDontSee('data-processor="viber"', false)->assertDontSee('data-processor="monri"', false);

        config([
            'messaging.channels.viber' => ['enabled' => true, 'auth_token' => 'x'],
            'messaging.channels.sms' => ['enabled' => true, 'api_key' => 'k', 'base_url' => 'https://x.test'],
            'payments.monri.enabled' => true, 'payments.monri.authenticity_token' => 'a', 'payments.monri.merchant_key' => 'b',
            'fiscalization.jurisdictions.rs.enabled' => true,
        ]);
        $this->get('/politika-privatnosti')->assertSee('data-processor="viber"', false)->assertSee('data-processor="infobip"', false)
            ->assertSee('data-processor="monri"', false)->assertSee('data-processor="fiscal_serbia"', false);
    }

    #[Test]
    public function no_mail_provider_is_listed_when_mail_is_logged(): void
    {
        config(['mail.default' => 'log', 'legal.hosting' => []]);
        $this->assertNotContains('smtp_other', array_column(Subprocessors::active(), 'key'));
    }

    #[Test]
    public function cookie_page_lists_actually_used_cookies_without_banner(): void
    {
        config(['session.cookie' => 'lg_test_session']);

        $this->get('/politika-kolacica')->assertOk()
            ->assertSee('lg_test_session')->assertSee('XSRF-TOKEN')->assertSee('ui_locale')->assertSee('demo_attempt')
            ->assertDontSee('analytics', false)->assertDontSee('data-cookie-banner', false);
    }

    #[Test]
    public function imprint_shows_company_from_environment_config(): void
    {
        config(['legal.company.name' => 'Test Firma d.o.o.', 'legal.company.id_number' => '1234567890123', 'legal.privacy_email' => 'privacy@example.test']);

        $this->get('/pravne-informacije')->assertSee('Test Firma d.o.o.')->assertSee('1234567890123')->assertSee('privacy@example.test');
    }

    #[Test]
    public function data_request_is_mailed_to_privacy_address_and_not_stored(): void
    {
        Mail::fake();
        config(['legal.privacy_email' => 'privacy@example.test']);

        $this->get('/zahtjev-podataka')->assertOk()->assertSee('data-legal-block="request-form"', false);
        $this->post('/zahtjev-podataka', ['kind' => 'access', 'name' => 'Ana', 'contact' => 'ana@example.test', 'details' => 'Molim pristup.'])
            ->assertRedirect('/zahtjev-podataka');
        Mail::assertSent(DataRequestMail::class, fn (DataRequestMail $m) => $m->hasTo('privacy@example.test') && $m->kind === 'access');
    }

    #[Test]
    public function data_request_form_is_hidden_without_privacy_address(): void
    {
        config(['legal.privacy_email' => null]);

        $this->get('/zahtjev-podataka')->assertOk()->assertDontSee('data-legal-block="request-form"', false);
        $this->post('/zahtjev-podataka', ['kind' => 'access', 'name' => 'Ana', 'contact' => 'ana@example.test', 'details' => 'x'])->assertNotFound();
    }

    #[Test]
    public function sitemap_lists_legal_pages_only_when_reviewed(): void
    {
        config(['legal.reviewed' => false]);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('politika-privatnosti');

        config(['legal.reviewed' => true]);
        $response = $this->get('/sitemap.xml')->assertOk();
        foreach (LegalPages::PATHS as $path) {
            $response->assertSee("/{$path}", false);
        }
    }

    private function completeDemo(): void
    {
        $this->post('/demo-test')->assertRedirect('/demo-test/pitanja');
        $this->get('/demo-test/pitanja')->assertOk();
        $answers = [];
        foreach (config('demo_test.questions') as $q) {
            $answers[$q['id']] = $q['correct'];
        }
        $this->post('/demo-test/pitanja', ['answers' => $answers])->assertRedirect('/demo-test/zavrseno');
    }

    #[Test]
    public function demo_registration_shows_checkbox_requires_acceptance_and_records_version(): void
    {
        $this->completeDemo();
        $this->get('/demo-test/zavrseno')->assertOk()->assertSee('name="accept_legal"', false)->assertSee('/politika-privatnosti', false);

        $this->post('/demo-test/registracija', ['email' => 'lg@example.test', 'password' => 'dovoljno-dugacka-lozinka'])->assertSessionHasErrors('accept_legal');
        $this->assertSame(0, DB::table('users')->where('email', 'lg@example.test')->count());
        $this->assertSame(0, DB::table('legal_acceptances')->count());

        $this->post('/demo-test/registracija', ['email' => 'lg@example.test', 'accept_legal' => '1', 'password' => 'dovoljno-dugacka-lozinka'])->assertRedirect('/demo-test/potvrda');
        $row = DB::table('legal_acceptances')->sole();
        $this->assertSame(config('legal.version'), $row->version);
        $this->assertSame('demo_registration', $row->source);
        $this->assertSame(['terms', 'privacy'], json_decode((string) $row->documents, true));
        $this->assertSame((string) DB::table('users')->where('email', 'lg@example.test')->value('id'), $row->user_id);
        $this->assertNotNull($row->accepted_at);
    }

    #[Test]
    public function school_invite_acceptance_requires_the_checkbox_and_records_it(): void
    {
        $org = Organization::factory()->create();
        $this->selectOrganization($org->id);
        $secret = bin2hex(random_bytes(32));
        $invite = (string) Str::uuid();
        DB::table('school_owner_invites')->insert([
            'id' => $invite, 'organization_id' => $org->id, 'email' => 'owner@example.test',
            'secret_hash' => hash('sha256', $secret), 'expires_at' => now()->addDay(),
        ]);
        $url = "/skola/poziv/{$org->id}/{$invite}";
        $this->get($url.'?key='.$secret)->assertOk()->assertSee('name="accept_legal"', false);

        $body = ['key' => $secret, 'password' => 'veoma-dugacka-lozinka-1', 'password_confirmation' => 'veoma-dugacka-lozinka-1'];
        $this->post($url, $body)->assertSessionHasErrors('accept_legal');
        $this->assertSame(0, DB::table('legal_acceptances')->count());

        $this->post($url, $body + ['accept_legal' => '1'])->assertRedirect();
        $this->assertSame('school_invite', DB::table('legal_acceptances')->sole()->source);
    }

    #[Test]
    public function locale_switch_returns_to_the_legal_page(): void
    {
        $this->post('/jezik', ['locale' => 'en', 'next' => '/politika-privatnosti'])->assertRedirect('/politika-privatnosti');
        $this->post('/jezik', ['locale' => 'en', 'next' => 'https://evil.test/'])->assertRedirect(route('home'));
    }

    #[Test]
    public function unknown_legal_path_is404(): void
    {
        $this->get('/pravni-nepostojeci')->assertNotFound();
    }
}
