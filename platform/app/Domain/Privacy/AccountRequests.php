<?php

declare(strict_types=1);

namespace App\Domain\Privacy;

use App\Mail\AccountRequestLink;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Zahtjevi za brisanje/izvoz naloga polaznika (B1). Javni zahtjev UVIJEK daje isti odgovor (bez otkrivanja da li adresa postoji); veza iz
 * e-maila je potpisana, istice, jednokratna je, a GET samo prikazuje stranicu: radnju izvrsava tek POST. Brisanje ima grace period i moze se
 * opozvati; stvarnu anonimizaciju radi `accounts:process-erasures`. Nalog osoblja se ovim putem ne brise. Pravni rokovi su nepotvrdjeni.
 */
final class AccountRequests
{
    public const array KINDS = ['erasure', 'export'];

    public function __construct(private readonly AccountErasure $erasure) {}

    /** Neutralno: nikad ne otkriva postojanje naloga; jedini vidljiv efekat je e-mail (ako nalog postoji i ne prelazi limit). */
    public function request(string $email, string $kind): void
    {
        $email = mb_strtolower(trim($email));
        if (! in_array($kind, self::KINDS, true) || $email === '') {
            return;
        }
        $limiterKey = 'account-request:'.hash('sha256', $kind.'|'.$email);
        if (RateLimiter::tooManyAttempts($limiterKey, config()->integer('privacy.requests_per_hour', 3))) {
            return;
        }
        RateLimiter::hit($limiterKey, 3600);

        $user = User::query()->where('email', $email)->first();
        if (! $user instanceof User || ! AccountErasure::isErasable($user)) {
            return;
        }

        $secret = Str::random(40);
        $ttl = config()->integer('privacy.link_ttl_hours', 24);
        DB::table('account_requests')->where('user_id', $user->id)->where('kind', $kind)->whereNull('confirmed_at')->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
        $id = (string) Str::uuid();
        DB::table('account_requests')->insert([
            'id' => $id, 'user_id' => $user->id, 'kind' => $kind, 'token_hash' => hash('sha256', $secret), 'link_expires_at' => now()->addHours($ttl),
        ]);
        $this->audit('account.'.$kind.'_requested', $user->id);

        $link = URL::temporarySignedRoute('privacy.confirm', now()->addHours($ttl), ['accountRequest' => $id, 'secret' => $secret]);
        Mail::to($email)->send(new AccountRequestLink($kind, $link, $ttl, in_array($user->locale, ['sr', 'bs', 'hr', 'sl', 'mk', 'en'], true) ? $user->locale : 'sr'));
    }

    /** Za prikaz stranice potvrde (bez izmjene stanja). @return string|null vrsta zahtjeva ako je veza i dalje upotrebljiva */
    public function peek(string $id, string $secret): ?string
    {
        $row = $this->usable($id, $secret);

        return $row !== null && is_string($row->kind) ? $row->kind : null;
    }

    /**
     * Izvrsava potvrdu (samo iz POST-a). Brisanje: zakazuje anonimizaciju poslije grace perioda. Izvoz: vraca podatke.
     *
     * @return array{kind: 'erasure', scheduled_for: string}|array{kind: 'export', data: array<string, mixed>}|null null = nevazeca veza
     */
    public function confirm(string $id, string $secret): ?array
    {
        return DB::transaction(function () use ($id, $secret): ?array {
            $row = $this->usable($id, $secret, lock: true);
            if ($row === null) {
                return null;
            }
            $user = User::query()->find($row->user_id);
            if (! $user instanceof User || ! AccountErasure::isErasable($user)) {
                return null;
            }

            if ($row->kind === 'export') {
                DB::table('account_requests')->where('id', $row->id)->update(['confirmed_at' => now(), 'executed_at' => now()]);
                $this->audit('account.export_delivered', $user->id);

                return ['kind' => 'export', 'data' => app(StudentDataExport::class)->build($user)];
            }

            $scheduled = Carbon::today()->addDays(config()->integer('privacy.erasure_grace_days', 14))->toDateString();
            DB::table('account_requests')->where('id', $row->id)->update(['confirmed_at' => now(), 'scheduled_for' => $scheduled]);
            $this->audit('account.erasure_confirmed', $user->id, ['scheduled_for' => $scheduled]);

            return ['kind' => 'erasure', 'scheduled_for' => $scheduled];
        });
    }

    /** Prijavljeni polaznik zakazuje brisanje direktno (isti grace period). */
    public function scheduleForUser(User $user): string
    {
        if (! AccountErasure::isErasable($user)) {
            throw new \DomainException('not_erasable');
        }
        $existing = $this->pendingErasure($user);
        if ($existing !== null) {
            return is_string($existing->scheduled_for) ? $existing->scheduled_for : '';
        }
        $scheduled = Carbon::today()->addDays(config()->integer('privacy.erasure_grace_days', 14))->toDateString();
        DB::table('account_requests')->insert([
            'user_id' => $user->id, 'kind' => 'erasure', 'token_hash' => hash('sha256', Str::random(40)), 'link_expires_at' => now(),
            'confirmed_at' => now(), 'scheduled_for' => $scheduled,
        ]);
        $this->audit('account.erasure_confirmed', $user->id, ['scheduled_for' => $scheduled, 'via' => 'portal']);

        return $scheduled;
    }

    public function pendingErasure(User $user): ?object
    {
        return DB::table('account_requests')->where('user_id', $user->id)->where('kind', 'erasure')->whereNotNull('scheduled_for')
            ->whereNull('executed_at')->whereNull('cancelled_at')->first();
    }

    public function cancel(User $user): bool
    {
        $count = DB::table('account_requests')->where('user_id', $user->id)->where('kind', 'erasure')->whereNull('executed_at')->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);
        if ($count > 0) {
            $this->audit('account.erasure_cancelled', $user->id);
        }

        return $count > 0;
    }

    /** Anonimizuje naloge kojima je grace period istekao. Idempotentno. @return int broj obradjenih */
    public function processDue(?Carbon $today = null): int
    {
        $today ??= Carbon::today();
        $done = 0;
        foreach (DB::table('account_requests')->where('kind', 'erasure')->whereNotNull('scheduled_for')->where('scheduled_for', '<=', $today->toDateString())
            ->whereNull('executed_at')->whereNull('cancelled_at')->orderBy('scheduled_for')->limit(200)->get() as $row) {
            $user = User::query()->find($row->user_id);
            if (! $user instanceof User || ! AccountErasure::isErasable($user)) {
                DB::table('account_requests')->where('id', $row->id)->update(['cancelled_at' => now()]);

                continue;
            }
            $this->erasure->execute($user);
            DB::table('account_requests')->where('id', $row->id)->update(['executed_at' => now()]);
            $done++;
        }

        return $done;
    }

    private function usable(string $id, string $secret, bool $lock = false): ?object
    {
        if (! Str::isUuid($id) || preg_match('/^[A-Za-z0-9]{40}$/', $secret) !== 1) {
            return null;
        }
        $query = DB::table('account_requests')->where('id', $id)->where('token_hash', hash('sha256', $secret))
            ->whereNull('confirmed_at')->whereNull('cancelled_at')->where('link_expires_at', '>', now());

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    /** @param array<string, mixed> $context */
    private function audit(string $action, string $userId, array $context = []): void
    {
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $userId, 'action' => $action, 'resource_type' => 'user', 'resource_id' => $userId, 'result' => 'ok',
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
        ]);
    }
}
