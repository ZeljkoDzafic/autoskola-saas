<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Mail\VerifyDemoEmail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

/**
 * Potvrda e-mail adrese za nalog otvoren kroz javni demo test (polaznik bez skole). Dok je potvrda otvorena, rezultat testa se ne
 * prikazuje. Veza je potpisana i vezana za trenutnu adresu naloga (hash adrese), pa promjena adrese ponistava staru vezu.
 * Samo nalozi s `email_verification_pending` prolaze ovim tokom; nalozi koje otvara skola se ne diraju.
 */
final class DemoEmailVerification
{
    private const int LINK_HOURS = 48;

    private const int SENDS_PER_HOUR = 3;

    public function markPending(User $user): void
    {
        DB::table('users')->where('id', $user->id)->update(['email_verification_pending' => true, 'email_verified_at' => null]);
        $user->forceFill(['email_verification_pending' => true, 'email_verified_at' => null])->syncOriginal();
    }

    public function needsVerification(User $user): bool
    {
        return $user->email_verification_pending && $user->email_verified_at === null;
    }

    /** @return bool false ako je dnevni limit slanja potrosen ili nalog nema adresu */
    public function send(User $user): bool
    {
        if ($user->email === null || $user->email === '') {
            return false;
        }
        $key = 'demo-verify-mail|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::SENDS_PER_HOUR)) {
            return false;
        }
        RateLimiter::hit($key, 3600);

        $link = URL::temporarySignedRoute('demo.verify.confirm', now()->addHours(self::LINK_HOURS), ['user' => $user->id, 'hash' => $this->hash($user)]);
        $locale = in_array($user->locale, ['sr', 'bs', 'hr', 'sl', 'mk', 'en'], true) ? $user->locale : 'sr';
        Mail::to($user->email)->send(new VerifyDemoEmail($link, self::LINK_HOURS, $locale));

        return true;
    }

    /** Potvrdjuje adresu ako hash odgovara trenutnoj adresi naloga. */
    public function verify(User $user, string $hash): bool
    {
        if (! hash_equals($this->hash($user), $hash)) {
            return false;
        }
        if ($user->email_verified_at === null) {
            DB::table('users')->where('id', $user->id)->update(['email_verified_at' => now(), 'email_verification_pending' => false]);
            DB::table('access_audit_logs')->insert([
                'actor_user_id' => $user->id, 'action' => 'demo_test.email_verified', 'resource_type' => 'user', 'resource_id' => $user->id, 'context' => '{}',
            ]);
        }

        return true;
    }

    private function hash(User $user): string
    {
        return hash('sha256', mb_strtolower((string) $user->email));
    }
}
