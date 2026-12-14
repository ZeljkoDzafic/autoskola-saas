<?php

declare(strict_types=1);

namespace App\Support\Legal;

/**
 * Spisak podobrađivača i primalaca generisan iz STVARNO uključenih servisa u konfiguraciji.
 *
 * Nijedna stavka nije ručno upisana osim hostinga (nije vidljiv iz konfiguracije aplikacije). Kanal ili provajder
 * koji je isključen ili nema ključeve ("fail-closed", kao i u kodu koji šalje) se ne prikazuje.
 * Lokacije obrade su pretpostavke iz opšteg znanja i nose oznaku [PROVJERA] u lang/legal.php (docs/LEGAL.md).
 */
final class Subprocessors
{
    /** SMTP host (config mail.mailers.smtp.host) => ključ u lang/legal.php (sub.*). */
    private const array SMTP_HOSTS = [
        'smtp-relay.brevo.com' => 'brevo',
        'smtp.resend.com' => 'resend',
        'in-v3.mailjet.com' => 'mailjet',
        'smtp-pulse.com' => 'sendpulse',
        'live.smtp.mailtrap.io' => 'mailtrap',
    ];

    /** Jurisdikcija fiskalizacije (config fiscalization.jurisdictions) => ključ u lang/legal.php. */
    private const array FISCAL = [
        'ba-fbih' => 'fiscal_fbi', 'ba-srp' => 'fiscal_rs', 'rs' => 'fiscal_serbia', 'mk' => 'fiscal_mk',
    ];

    /** @return list<array{key: string, type: string}> type: processor | authority */
    public static function active(): array
    {
        $rows = [];
        foreach ((array) config('legal.hosting', []) as $host) {
            $rows[] = ['key' => (string) $host, 'type' => 'processor'];
        }

        foreach (self::mailProviders() as $key) {
            $rows[] = ['key' => $key, 'type' => 'processor'];
        }

        foreach (['telegram', 'viber'] as $channel) {
            if (self::channelUsable($channel)) {
                $rows[] = ['key' => $channel, 'type' => 'processor'];
            }
        }

        if (self::channelUsable('sms')) {
            $rows[] = ['key' => 'infobip', 'type' => 'processor'];
        }

        if ((bool) config('payments.monri.enabled') && filled(config('payments.monri.authenticity_token')) && filled(config('payments.monri.merchant_key'))) {
            $rows[] = ['key' => 'monri', 'type' => 'processor'];
        }

        foreach ((array) config('fiscalization.jurisdictions', []) as $code => $j) {
            if (($j['enabled'] ?? false) === true && isset(self::FISCAL[$code])) {
                $rows[] = ['key' => self::FISCAL[$code], 'type' => 'authority'];
            }
        }

        return $rows;
    }

    /** @return list<string> */
    private static function mailProviders(): array
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array', 'null', 'failover'], true)) {
            return [];
        }

        $host = strtolower((string) config('mail.mailers.smtp.host'));

        return $host === '' ? [] : [self::SMTP_HOSTS[$host] ?? 'smtp_other'];
    }

    private static function channelUsable(string $channel): bool
    {
        $c = (array) config("messaging.channels.{$channel}", []);
        if (! (bool) ($c['enabled'] ?? false)) {
            return false;
        }

        return match ($channel) {
            'telegram' => filled($c['bot_token'] ?? null),
            'viber' => filled($c['auth_token'] ?? null),
            'sms' => filled($c['api_key'] ?? null) && filled($c['base_url'] ?? null),
            default => false,
        };
    }
}
