<?php

declare(strict_types=1);

namespace App\Support\Legal;

use App\Domain\Guardians\GuardianAccess;

/** Registar javnih pravnih stranica: ključ stranice => putanja (isti URL-ovi u svim proizvodima). */
final class LegalPages
{
    /** @var array<string, string> */
    public const PATHS = [
        'terms' => 'uslovi-koristenja',
        'privacy' => 'politika-privatnosti',
        'cookies' => 'politika-kolacica',
        'dpa' => 'obrada-podataka',
        'imprint' => 'pravne-informacije',
        'request' => 'zahtjev-podataka',
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::PATHS);
    }

    public static function url(string $key): string
    {
        return url('/'.self::PATHS[$key]);
    }

    /** HTML rečenice pristanka sa linkovima na uslove i politiku privatnosti (za kvačicu pri registraciji). */
    public static function acceptHtml(): string
    {
        return str_replace(
            [':terms', ':privacy'],
            [
                '<a href="'.e(self::url('terms')).'" target="_blank" rel="noopener">'.e((string) __('legal.register_accept_terms')).'</a>',
                '<a href="'.e(self::url('privacy')).'" target="_blank" rel="noopener">'.e((string) __('legal.register_accept_privacy')).'</a>',
            ],
            e((string) __('legal.register_accept')),
        );
    }

    /**
     * Parametri koje svaki tekst u lang/legal.php smije koristiti.
     *
     * @return array<string, string|int>
     */
    public static function params(): array
    {
        return [
            'pending' => (string) config('legal.pending_tag'),
            'verify' => (string) config('legal.verify_tag'),
            'company' => (string) (config('legal.company.name') ?: '[POPUNITI]'),
            'email' => (string) (config('legal.privacy_email') ?: '[POPUNITI]'),
            'version' => (string) config('legal.version'),
            'days' => (int) config('legal.request_response_days'),
            'grace' => (int) config('privacy.erasure_grace_days'),
            'link_hours' => (int) config('privacy.link_ttl_hours'),
            'msg_months' => (int) config('privacy.retention.message_log.months'),
            'code_months' => (int) config('privacy.retention.messaging_link_codes.months'),
            'guardian_months' => (int) config('privacy.retention.guardian_links.months'),
            'guardian_days' => (int) GuardianAccess::MAX_DAYS,
            'guardian_default_days' => (int) GuardianAccess::DEFAULT_DAYS,
            'request_months' => (int) config('privacy.retention.account_requests.months'),
            'inactive_months' => (int) config('privacy.retention.inactive_students.months'),
            'min_leaderboard' => (int) config('training.leaderboard.min_participants'),
            'session_minutes' => (int) config('session.lifetime', 120),
        ];
    }
}
