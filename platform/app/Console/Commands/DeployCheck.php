<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\FiscalJurisdiction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Release gate iz docs/DEPLOYMENT.md pretvoren u jednu komandu (`php artisan deploy:check`).
 *
 * Sve provjere su READ-ONLY. Izlazni kod: 0 ako su svi FAIL uslovi cisti, 1 ako bilo koji padne.
 * Upozorenja (WARN) ne obaraju izlazni kod.
 */
final class DeployCheck extends Command
{
    protected $signature = 'deploy:check';

    protected $description = 'Provjerava produkcijski release gate (DB rola/RLS, konfiguracija, fiskalizacija, Redis)';

    private int $failures = 0;

    public function handle(): int
    {
        $this->failures = 0;

        $this->checkAppConfig();
        $this->checkDatabaseRole();
        $this->checkRowLevelSecurity();
        $this->checkRlsIsFailClosed();
        $this->checkFiscalization();
        $this->checkRedis();

        $this->newLine();

        if ($this->failures > 0) {
            $this->error("Release gate NIJE prosao: {$this->failures} provjera pala.");

            return self::FAILURE;
        }

        $this->info('Release gate prosao.');

        return self::SUCCESS;
    }

    private function checkAppConfig(): void
    {
        $this->components->info('Konfiguracija aplikacije');

        $this->assert('APP_ENV je production', config('app.env') === 'production');
        $this->assert('APP_DEBUG je false', config('app.debug') === false);
        $this->assert('APP_KEY je postavljen', $this->configString('app.key') !== '');

        $appUrl = $this->configString('app.url');
        $this->assert(
            'APP_URL je https i bez placeholdera',
            str_starts_with($appUrl, 'https://') && ! str_contains($appUrl, 'example.com') && ! str_contains($appUrl, 'localhost'),
            $appUrl === '' ? 'prazan' : $appUrl,
        );

        $this->assert('SESSION_SECURE_COOKIE je true', config('session.secure') === true);
        $this->assert('STAFF_MFA_REQUIRED je true', config('security.staff_mfa_required') === true);

        $expiration = config('sanctum.expiration');
        $this->assert('API tokeni imaju rok trajanja (SANCTUM_TOKEN_EXPIRATION_MINUTES)', is_int($expiration) && $expiration > 0);

        // Horizon slusa samo redis red; sa drugim driverom poslovi tiho ostaju neobradjeni.
        $queue = $this->configString('queue.default');
        $this->assert('QUEUE_CONNECTION je redis', $queue === 'redis', $queue !== '' ? "trenutno: {$queue}" : null);

        $this->suggest('CACHE_STORE je redis', $this->configString('cache.default') === 'redis');
        $this->suggest('SESSION_DRIVER je redis', $this->configString('session.driver') === 'redis');
        $this->suggest(
            'MAIL_MAILER nije log/array',
            ! in_array($this->configString('mail.default'), ['log', 'array'], true),
            'obavijesti i podsjetnici se ne isporucuju',
        );
        $this->suggest('TRUSTED_HOSTS je postavljen (vozacka.net)', (array) config('app.trusted_hosts') !== []);
        $this->suggest('SENTRY_LARAVEL_DSN je postavljen', $this->configString('sentry.dsn') !== '');
    }

    private function checkDatabaseRole(): void
    {
        $this->components->info('Aplikaciona DB rola (README, Coolify korak 4)');

        try {
            /** @var object{rolsuper: bool, rolbypassrls: bool, current_user: string}|null $role */
            $role = DB::selectOne('SELECT current_user, rolsuper, rolbypassrls FROM pg_roles WHERE rolname = current_user');
        } catch (Throwable $failure) {
            $this->assert('konekcija na bazu radi', false, $failure->getMessage());

            return;
        }

        if ($role === null) {
            $this->assert('rola je vidljiva u pg_roles', false);

            return;
        }

        // Superuser i BYPASSRLS zaobilaze sve RLS politike, pa tenant izolacije tada nema iako
        // su politike uredno kreirane.
        $this->assert("aplikaciona rola ({$role->current_user}) NIJE superuser", $role->rolsuper === false);
        $this->assert("aplikaciona rola ({$role->current_user}) NEMA BYPASSRLS", $role->rolbypassrls === false);
    }

    /**
     * Svaka tabela sa organization_id (osim organization_memberships, koje se cita prije tenant
     * konteksta) mora imati RLS i politiku. Tabele koje aplikaciona rola posjeduje moraju imati i
     * FORCE; ako rola nije vlasnik (preporuceno), RLS vazi i bez FORCE.
     */
    private function checkRowLevelSecurity(): void
    {
        $this->components->info('Row Level Security');

        try {
            /** @var list<object{relname: string, relrowsecurity: bool, relforcerowsecurity: bool, is_owner: bool, policies: int}> $rows */
            $rows = DB::select("
                SELECT c.relname,
                       c.relrowsecurity,
                       c.relforcerowsecurity,
                       (pg_get_userbyid(c.relowner) = current_user) AS is_owner,
                       (SELECT count(*) FROM pg_policy p WHERE p.polrelid = c.oid) AS policies
                FROM pg_class c
                JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE n.nspname = current_schema() AND c.relkind = 'r'
                  AND c.relname <> 'organization_memberships'
                  AND EXISTS (SELECT 1 FROM information_schema.columns k
                              WHERE k.table_schema = n.nspname AND k.table_name = c.relname
                                AND k.column_name = 'organization_id')
                ORDER BY c.relname
            ");
        } catch (Throwable $failure) {
            $this->assert('RLS metapodaci su citljivi', false, $failure->getMessage());

            return;
        }

        $this->assert('pronadjene tenant tabele (migracije su pokrenute)', $rows !== []);

        foreach ($rows as $row) {
            $this->assert(
                "{$row->relname}: RLS ENABLE + politika".($row->is_owner ? ' + FORCE (rola je vlasnik)' : ''),
                $row->relrowsecurity && (int) $row->policies > 0 && (! $row->is_owner || $row->relforcerowsecurity),
            );
        }
    }

    /**
     * Ziv dokaz da je izolacija fail-closed: citanje zasticene tabele bez tenant konteksta
     * mora vratiti 0 redova.
     */
    private function checkRlsIsFailClosed(): void
    {
        $this->components->info('RLS fail-closed provjera');

        try {
            DB::statement('RESET autoskola.organization_id');

            /** @var object{count: int}|null $result */
            $result = DB::selectOne('SELECT count(*) AS count FROM students');

            $this->assert(
                'citanje bez organization_id vraca 0 redova',
                $result !== null && (int) $result->count === 0,
                $result !== null ? "vraceno {$result->count}" : null,
            );
        } catch (Throwable $failure) {
            $this->assert('citanje bez organization_id vraca 0 redova', false, $failure->getMessage());
        }
    }

    /**
     * Fiskalizacija je fail-closed i iskljucena po zadanom. Ukljucena jurisdikcija bez endpointa
     * je neispravna konfiguracija; ukljucivanje je poslovna odluka koja trazi ovlasteni servis.
     */
    private function checkFiscalization(): void
    {
        $this->components->info('Fiskalizacija');

        foreach (FiscalJurisdiction::cases() as $jurisdiction) {
            $config = config('fiscalization.jurisdictions.'.$jurisdiction->value);
            $enabled = is_array($config) && ($config['enabled'] ?? false) === true;
            $endpoint = is_array($config) && is_string($config['endpoint'] ?? null) ? trim($config['endpoint']) : '';

            if (! $enabled) {
                $this->suggest("{$jurisdiction->value}: fiskalizacija iskljucena (fail-closed)", true);

                continue;
            }

            $this->assert("{$jurisdiction->value}: ukljucena fiskalizacija ima endpoint", $endpoint !== '');
        }
    }

    private function checkRedis(): void
    {
        $this->components->info('Redis');

        try {
            Redis::connection()->command('ping', []);
            $this->assert('Redis odgovara na PING', true);
        } catch (Throwable $failure) {
            $this->assert('Redis odgovara na PING', false, $failure->getMessage());
        }
    }

    private function configString(string $key): string
    {
        $value = config($key);

        return is_string($value) ? $value : '';
    }

    /** Preporuka, ne uslov: ispisuje WARN i ne utice na izlazni kod. */
    private function suggest(string $label, bool $passed, ?string $detail = null): void
    {
        if ($passed) {
            $this->components->twoColumnDetail($label, '<fg=green>OK</>');

            return;
        }

        $this->components->twoColumnDetail($label.($detail !== null ? " ({$detail})" : ''), '<fg=yellow>WARN</>');
    }

    private function assert(string $label, bool $passed, ?string $detail = null): void
    {
        if ($passed) {
            $this->components->twoColumnDetail($label, '<fg=green>OK</>');

            return;
        }

        $this->failures++;
        $this->components->twoColumnDetail($label.($detail !== null ? " ({$detail})" : ''), '<fg=red>FAIL</>');
    }
}
