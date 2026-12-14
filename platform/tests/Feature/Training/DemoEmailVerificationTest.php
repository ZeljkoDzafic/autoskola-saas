<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Mail\VerifyDemoEmail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\DatabaseTestCase;

/** Nalog otvoren kroz demo test mora potvrditi e-mail prije nego sto vidi rezultat; potpisana veza, bez otkrivanja naloga. */
final class DemoEmailVerificationTest extends DatabaseTestCase
{
    private function finishedAttempt(): void
    {
        $this->post('/demo-test')->assertRedirect('/demo-test/pitanja');
        $answers = [];
        foreach (config('demo_test.questions') as $q) {
            $answers[$q['id']] = $q['correct'];
        }
        $this->post('/demo-test/pitanja', ['answers' => $answers])->assertRedirect('/demo-test/zavrseno');
    }

    private function register(string $email = 'novi@example.com'): User
    {
        $this->finishedAttempt();
        $this->post('/demo-test/registracija', ['email' => $email, 'accept_legal' => '1', 'password' => 'dovoljno-duga-lozinka'])->assertRedirect('/demo-test/potvrda');

        return User::query()->where('email', $email)->firstOrFail();
    }

    public function test_registration_sends_a_signed_link_and_hides_the_result_until_it_is_opened(): void
    {
        Mail::fake();
        $user = $this->register();

        Mail::assertSent(VerifyDemoEmail::class, fn (VerifyDemoEmail $mail): bool => $mail->hasTo('novi@example.com') && str_contains($mail->link, 'signature='));
        $this->assertTrue($user->email_verification_pending);
        $this->assertNull($user->email_verified_at);

        $this->get('/demo-test/rezultat')->assertRedirect('/demo-test/potvrda');
        $this->get('/demo-test/potvrda')->assertOk()->assertSee('novi@example.com')->assertDontSee(config('demo_test.questions')[0]['explanation']);

        $link = null;
        Mail::assertSent(VerifyDemoEmail::class, function (VerifyDemoEmail $mail) use (&$link): bool {
            $link = $mail->link;

            return true;
        });
        $this->get((string) $link)->assertRedirect('/demo-test/rezultat');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->email_verification_pending);
        auth()->forgetGuards(); // test dijeli aplikaciju izmedju zahtjeva; u produkciji svaki zahtjev ucitava korisnika iznova
        $this->get('/demo-test/rezultat')->assertOk();
        $this->get('/demo-test/potvrda')->assertRedirect('/demo-test/rezultat');
    }

    public function test_link_works_from_another_browser_and_then_the_login_shows_the_result(): void
    {
        Mail::fake();
        $user = $this->register();
        $link = '';
        Mail::assertSent(VerifyDemoEmail::class, function (VerifyDemoEmail $mail) use (&$link): bool {
            $link = $mail->link;

            return true;
        });
        auth()->logout();
        $this->flushSession();

        $this->get($link)->assertRedirect('/demo-test/zavrseno');
        $this->assertNotNull($user->fresh()?->email_verified_at);
    }

    public function test_tampered_expired_or_foreign_links_are_rejected(): void
    {
        Mail::fake();
        $user = $this->register();
        $link = '';
        Mail::assertSent(VerifyDemoEmail::class, function (VerifyDemoEmail $mail) use (&$link): bool {
            $link = $mail->link;

            return true;
        });

        $this->get(str_replace('signature=', 'signature=0', $link))->assertForbidden();
        $this->get('/demo-test/potvrda/'.$user->id.'/'.hash('sha256', 'neko@example.com'))->assertForbidden();

        $other = route('demo.verify.confirm', ['user' => $user->id, 'hash' => hash('sha256', 'neko@example.com')]);
        $signedWrongHash = URL::temporarySignedRoute('demo.verify.confirm', now()->addHour(), ['user' => $user->id, 'hash' => hash('sha256', 'neko@example.com')]);
        $this->assertNotSame($other, $signedWrongHash);
        $this->get($signedWrongHash)->assertForbidden();

        $expired = URL::temporarySignedRoute('demo.verify.confirm', now()->subMinute(), ['user' => $user->id, 'hash' => hash('sha256', 'novi@example.com')]);
        $this->get($expired)->assertForbidden();
        $this->assertNull($user->fresh()?->email_verified_at);
    }

    public function test_resend_is_limited_and_existing_accounts_are_not_affected(): void
    {
        Mail::fake();
        $this->register();

        // Registracija je potrosila jedno slanje od tri na sat.
        $this->post('/demo-test/potvrda')->assertRedirect('/demo-test/potvrda')->assertSessionHas('verify_sent');
        $this->post('/demo-test/potvrda')->assertRedirect('/demo-test/potvrda')->assertSessionHas('verify_sent');
        $this->post('/demo-test/potvrda')->assertRedirect('/demo-test/potvrda')->assertSessionHas('verify_limited');
        Mail::assertSent(VerifyDemoEmail::class, 3);

        // Nalog koji je otvorila skola (bez zastavice) i dalje vidi rezultat odmah nakon prijave.
        $this->flushSession();
        auth()->logout();
        $existing = User::create(['email' => 'stari@example.com', 'password_hash' => bcrypt('lozinka-za-test-123'), 'locale' => 'bs', 'mfa_required' => false, 'is_platform_admin' => false, 'has_email_authentication' => false]);
        $this->finishedAttempt();
        $this->post('/demo-test/prijava', ['email' => 'stari@example.com', 'password' => 'lozinka-za-test-123'])->assertRedirect('/demo-test/rezultat');
        $this->get('/demo-test/rezultat')->assertOk();
        $this->assertFalse($existing->fresh()?->email_verification_pending);
    }
}
