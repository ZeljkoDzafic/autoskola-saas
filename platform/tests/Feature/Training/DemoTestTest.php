<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\DemoTest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

/** Javni demo test: bez prijave, rezultat iza besplatne registracije, token bez licnih podataka, mjerenje konverzije. */
final class DemoTestTest extends DatabaseTestCase
{
    use ProbesRls;

    /** @return array<string, string> */
    private function answers(bool $allCorrect = true): array
    {
        $out = [];
        foreach (config('demo_test.questions') as $i => $q) {
            $out[$q['id']] = $allCorrect || $i > 0 ? $q['correct'] : collect(array_keys($q['options']))->first(fn ($k) => $k !== $q['correct']);
        }

        return $out;
    }

    private function startAndSubmit(bool $allCorrect = true): void
    {
        $this->post('/demo-test')->assertRedirect('/demo-test/pitanja');
        $this->get('/demo-test/pitanja')->assertOk();
        $this->post('/demo-test/pitanja', ['answers' => $this->answers($allCorrect)])->assertRedirect('/demo-test/zavrseno');
    }

    public function test_intro_says_up_front_that_the_result_opens_after_registration_and_that_this_is_a_demo(): void
    {
        $this->get('/demo-test')->assertOk()
            ->assertSee(__('training.demo.how_2'))->assertSee(__('training.demo.disclaimer'))->assertSee(__('training.demo.badge'));
    }

    public function test_questions_page_is_public_labelled_demo_and_never_leaks_answers_or_explanations(): void
    {
        $this->post('/demo-test');
        $html = $this->get('/demo-test/pitanja')->assertOk()->assertSee(__('training.demo.badge'))->assertSee('demo-stop.svg')->getContent();

        foreach (config('demo_test.questions') as $q) {
            $this->assertStringContainsString($q['text'], $html);
            $this->assertStringNotContainsString($q['explanation'], $html);
        }
        $this->assertStringNotContainsString('training-correct', $html);
        $this->assertFileExists(public_path('img/questions/demo-stop.svg'));
    }

    public function test_finishing_shows_the_registration_gate_not_the_result(): void
    {
        $this->startAndSubmit();

        $html = $this->get('/demo-test/zavrseno')->assertOk()->assertSee(__('training.demo.finished_title'))->assertSee(__('training.demo.register'))->getContent();
        $this->assertStringNotContainsString(config('demo_test.questions')[0]['explanation'], $html);
        $this->get('/demo-test/rezultat')->assertRedirect();
        $this->assertSame(1, DB::table('demo_attempts')->whereNotNull('completed_at')->whereNull('user_id')->count());
    }

    public function test_attempt_is_stored_under_a_hashed_token_without_personal_data(): void
    {
        $this->startAndSubmit();

        $row = DB::table('demo_attempts')->sole();
        $this->assertSame(64, strlen($row->token_hash));
        $this->assertNotSame(session('demo_attempt'), $row->token_hash);
        $this->assertSame(hash('sha256', (string) session('demo_attempt')), $row->token_hash);
        $this->assertSame(5, (int) $row->score);
        $this->assertNull($row->user_id);
    }

    public function test_incomplete_or_foreign_answers_are_rejected_and_the_attempt_stays_open(): void
    {
        $this->post('/demo-test');
        $this->post('/demo-test/pitanja', ['answers' => ['q1' => 'a']])->assertSessionHasErrors('answers');
        $this->post('/demo-test/pitanja', ['answers' => array_merge($this->answers(), ['q1' => 'z'])])->assertSessionHasErrors('answers');
        $this->assertNull(DB::table('demo_attempts')->sole()->completed_at);
    }

    public function test_registration_links_the_attempt_and_shows_the_result_with_explanations_right_away(): void
    {
        $this->startAndSubmit(allCorrect: false);

        $this->post('/demo-test/registracija', ['email' => 'novi@example.test', 'accept_legal' => '1', 'password' => 'dovoljno-dugacka-lozinka'])->assertRedirect('/demo-test/potvrda');

        $user = User::query()->where('email', 'novi@example.test')->sole();
        // Rezultat se otvara tek poslije potvrde e-maila (DemoEmailVerificationTest); ovdje se potvrda simulira.
        $this->get('/demo-test/rezultat')->assertRedirect('/demo-test/potvrda');
        DB::table('users')->where('id', $user->id)->update(['email_verification_pending' => false, 'email_verified_at' => now()]);
        auth()->forgetGuards();
        $this->assertTrue(Hash::check('dovoljno-dugacka-lozinka', $user->password_hash));
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('marketing_opt_in_at'), 'marketing consent is opt-in, unchecked by default');
        $this->assertSame($user->id, DB::table('demo_attempts')->sole()->user_id);
        $this->get('/demo-test/rezultat')->assertOk()->assertSee('4 / 5')->assertSee(config('demo_test.questions')[0]['explanation']);
    }

    public function test_marketing_consent_is_separate_and_registration_does_not_depend_on_it(): void
    {
        $this->startAndSubmit();
        $this->post('/demo-test/registracija', ['email' => 'a@example.test', 'accept_legal' => '1', 'password' => 'dovoljno-dugacka-lozinka', 'marketing' => '1'])->assertRedirect('/demo-test/potvrda');

        $this->assertNotNull(DB::table('users')->where('email', 'a@example.test')->value('marketing_opt_in_at'));
        DB::table('users')->where('email', 'a@example.test')->update(['email_verification_pending' => false]);
        auth()->forgetGuards();
        $this->get('/demo-test/zavrseno')->assertRedirect('/demo-test/rezultat');
    }

    public function test_registration_rules_short_password_existing_email_honeypot_and_no_attempt(): void
    {
        $this->startAndSubmit();
        User::factory()->create(['email' => 'zauzet@example.test']);

        $this->post('/demo-test/registracija', ['email' => 'a@example.test', 'password' => 'kratka'])->assertSessionHasErrors('password');
        $this->post('/demo-test/registracija', ['email' => 'zauzet@example.test', 'accept_legal' => '1', 'password' => 'dovoljno-dugacka-lozinka'])->assertSessionHasErrors('email');
        $this->post('/demo-test/registracija', ['email' => 'a@example.test', 'password' => 'dovoljno-dugacka-lozinka', 'website' => 'spam'])->assertSessionHasErrors('website');
        $this->assertNull(DB::table('demo_attempts')->sole()->user_id);

        $this->flushSession();
        $this->post('/demo-test/registracija', ['email' => 'b@example.test', 'accept_legal' => '1', 'password' => 'dovoljno-dugacka-lozinka'])->assertNotFound();
    }

    public function test_existing_account_can_sign_in_to_see_the_result_but_staff_cannot_with_password_alone(): void
    {
        $user = User::factory()->create(['email' => 'stari@example.test', 'password_hash' => Hash::make('lozinka-lozinka-1')]);
        $this->startAndSubmit();

        $this->post('/demo-test/prijava', ['email' => 'stari@example.test', 'password' => 'pogresna'])->assertSessionHasErrors('email');
        $this->post('/demo-test/prijava', ['email' => 'stari@example.test', 'password' => 'lozinka-lozinka-1'])->assertRedirect('/demo-test/rezultat');
        $this->assertSame($user->id, DB::table('demo_attempts')->sole()->user_id);

        $admin = User::factory()->create(['email' => 'admin@example.test', 'password_hash' => Hash::make('lozinka-lozinka-1'), 'is_platform_admin' => true]);
        Auth::logout();
        $this->flushSession();
        $this->startAndSubmit();
        $this->post('/demo-test/prijava', ['email' => 'admin@example.test', 'password' => 'lozinka-lozinka-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotNull($admin->id);
    }

    public function test_conversion_is_measured_from_audit_events_and_old_anonymous_attempts_are_pruned(): void
    {
        $this->startAndSubmit();
        $this->flushSession();
        $this->startAndSubmit();
        $this->post('/demo-test/registracija', ['email' => 'k@example.test', 'accept_legal' => '1', 'password' => 'dovoljno-dugacka-lozinka']);

        $this->assertSame(['completed' => 2, 'linked' => 1, 'registered' => 1], app(DemoTest::class)->conversion());
        $this->artisan('demo:prune --stats')->expectsOutputToContain('Zavrseni demo testovi: 2')->assertSuccessful();

        DB::table('demo_attempts')->whereNull('user_id')->update(['created_at' => now()->subDays(31)]);
        $this->artisan('demo:prune')->expectsOutputToContain('Obrisano anonimnih pokusaja: 1')->assertSuccessful();
        $this->assertSame(1, DB::table('demo_attempts')->count(), 'linked attempt is kept');
    }

    public function test_rls_lets_the_public_only_insert_open_attempts_and_prune_only_old_anonymous_ones(): void
    {
        $user = User::factory()->create();
        DB::table('demo_attempts')->insert(['token_hash' => str_repeat('a', 64)]);
        DB::table('demo_attempts')->insert(['token_hash' => str_repeat('b', 64), 'user_id' => $user->id, 'completed_at' => now(), 'created_at' => now()->subDays(90)]);
        DB::table('demo_attempts')->where('token_hash', str_repeat('a', 64))->update(['created_at' => now()->subDays(40)]);

        [$forged, $deleted] = $this->asRestrictedRole(function () use ($user): array {
            try {
                DB::transaction(fn () => DB::table('demo_attempts')->insert(['token_hash' => str_repeat('c', 64), 'user_id' => $user->id]));
                $forged = false;
            } catch (QueryException) {
                $forged = true;
            }

            return [$forged, DB::table('demo_attempts')->where('created_at', '<', now()->subDays(30))->delete()];
        });

        $this->assertTrue($forged, 'public cannot create a pre-linked attempt');
        $this->assertSame(1, $deleted, 'only the anonymous old attempt is deletable');
        $this->assertSame(1, DB::table('demo_attempts')->count());
    }

    public function test_demo_is_listed_in_the_sitemap_and_result_pages_are_not_crawlable(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/demo-test', false);
        $this->get('/robots.txt')->assertSee('Disallow: /demo-test/rezultat', false);
    }
}
