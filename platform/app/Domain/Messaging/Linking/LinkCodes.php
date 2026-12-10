<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Linking;

use App\Domain\Messaging\ConsentService;
use App\Models\Student;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Vezivanje Telegram/Viber naloga polaznika (T-28). Polaznik u portalu trazi kod (deep link), pa sam otvori bota; webhook trosi kod
 * i upisuje opt-in sa chat_id/subscriber ID. Format koda: `<organization hex 32>_<tajna 24>` (stane u Telegram start parametar, 64 znaka).
 * Kod je jednokratan, vrijedi 15 minuta, u bazi je samo SHA-256.
 */
final class LinkCodes
{
    public const int TTL_MINUTES = 15;

    public function __construct(private readonly ConsentService $consents) {}

    public function issue(Student $student, string $channel): string
    {
        if (! in_array($channel, ['telegram', 'viber'], true)) {
            throw new \InvalidArgumentException('channel');
        }
        $secret = Str::random(24);
        DB::table('messaging_link_codes')->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->where('channel', $channel)->whereNull('used_at')->delete();
        DB::table('messaging_link_codes')->insert([
            'organization_id' => $student->organization_id, 'student_id' => $student->id, 'channel' => $channel,
            'code_hash' => hash('sha256', $secret), 'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        return str_replace('-', '', $student->organization_id).'_'.$secret;
    }

    public function deepLink(string $channel, string $code): ?string
    {
        if ($channel === 'telegram') {
            $bot = config('messaging.channels.telegram.bot_username');

            return is_string($bot) && $bot !== '' ? 'https://t.me/'.ltrim($bot, '@').'?start='.$code : null;
        }
        $uri = config('messaging.channels.viber.chat_uri');

        return is_string($uri) && $uri !== '' ? 'viber://pa?chatURI='.rawurlencode($uri).'&context='.rawurlencode($code) : null;
    }

    /** @return array{0: string, 1: string}|null organization id (uuid) i tajna */
    public static function parse(string $code): ?array
    {
        if (preg_match('/^([0-9a-f]{32})_([A-Za-z0-9]{24})$/', $code, $m) !== 1) {
            return null;
        }
        $hex = $m[1];
        $uuid = substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20);

        return Str::isUuid($uuid) ? [$uuid, $m[2]] : null;
    }

    /** Trosi kod: upisuje opt-in. Vraca false za nepoznat, istekao ili vec iskoristen kod (isti odgovor, bez enumeracije). */
    public function consume(string $code, string $channel, string $address): bool
    {
        $parsed = self::parse($code);
        if ($parsed === null) {
            return false;
        }
        [$organizationId, $secret] = $parsed;

        return DB::transaction(fn (): bool => app(TenantContext::class)->runFor($organizationId, function () use ($organizationId, $secret, $channel, $address): bool {
            app(SetsPostgresTenantVariable::class)->set($organizationId);
            $row = DB::table('messaging_link_codes')->where('organization_id', $organizationId)->where('code_hash', hash('sha256', $secret))
                ->where('channel', $channel)->whereNull('used_at')->where('expires_at', '>', now())->lockForUpdate()->first();
            if ($row === null) {
                return false;
            }
            $student = Student::query()->where('organization_id', $organizationId)->whereKey($row->student_id)->first();
            if ($student === null) {
                return false;
            }
            DB::table('messaging_link_codes')->where('id', $row->id)->update(['used_at' => now()]);
            $this->consents->optIn($student, $channel, $address, $channel.'_bot');

            return true;
        }));
    }

    /**
     * STOP bez tenant konteksta: odjavljuje svaki opt-in tog kanala sa tom adresom, skola po skola (organizations nije pod RLS).
     * Rijetka radnja, pa je prolaz po skolama prihvatljiv.
     *
     * @return int broj odjavljenih opt-in zapisa
     */
    public function optOutByAddress(string $channel, string $address): int
    {
        $count = 0;
        foreach (DB::table('organizations')->pluck('id') as $rawId) {
            $organizationId = is_string($rawId) ? $rawId : '';
            $count += DB::transaction(fn (): int => app(TenantContext::class)->runFor($organizationId, function () use ($organizationId, $channel, $address): int {
                app(SetsPostgresTenantVariable::class)->set($organizationId);
                $rows = DB::table('messaging_consents')->where('organization_id', $organizationId)->where('channel', $channel)
                    ->where('address', $address)->whereNotNull('opted_in_at')->whereNull('opted_out_at')->get();
                foreach ($rows as $row) {
                    $student = Student::query()->where('organization_id', $organizationId)->whereKey($row->student_id)->first();
                    if ($student !== null) {
                        $this->consents->optOut($student, $channel, $channel.'_stop');
                    }
                }

                return $rows->count();
            }));
        }

        return $count;
    }
}
