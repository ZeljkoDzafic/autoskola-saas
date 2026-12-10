<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Privacy\MarketingConsentService;
use App\Http\Middleware\SetUiLocale;
use App\Models\Organization;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Salje poruku polazniku prvim kanalom koji je (a) ukljucen i konfigurisan i (b) za koji postoji opt-in.
 * SMS/Viber/Telegram zahtijevaju eksplicitan opt-in zapis; e-mail ide na adresu polaznika osim ako je odjavljen.
 */
final class StudentMessenger
{
    public function __construct(private readonly ChannelRegistry $channels, private readonly EntitlementService $plans) {}

    /** @param array<string, string> $params @return bool poruka je poslana barem jednim kanalom */
    public function send(Student $student, string $template, array $params = [], ?string $dedupeKey = null, bool $includeEmail = true, ?string $consentPurpose = null): bool
    {
        $orgId = $student->organization_id;
        // B2: poruke koje traze marketinski pristanak (npr. o ispitu) ne idu bez aktivnog pristanka, ni jednim kanalom.
        if ($consentPurpose !== null && (bool) config('privacy.exam_messages_require_consent') && ! app(MarketingConsentService::class)->isActive($student, $consentPurpose)) {
            return false;
        }
        if ($dedupeKey !== null && DB::table('message_log')->where('organization_id', $orgId)->where('dedupe_key', $dedupeKey)->where('status', 'sent')->exists()) {
            return false;
        }

        $locale = in_array($student->locale, SetUiLocale::SUPPORTED, true) ? $student->locale : SetUiLocale::DEFAULT;
        $school = Organization::query()->whereKey($orgId)->value('public_name') ?? '';
        $text = (string) __('messaging.templates.'.$template, $params + ['school' => $school], $locale);
        $consents = DB::table('messaging_consents')->where('organization_id', $orgId)->where('student_id', $student->id)->get()->keyBy('channel');

        foreach ($this->channels->usable() as $channel) {
            $key = $channel->key();
            if (! $this->plans->allowsChannel($orgId, $key)) {
                continue;
            }
            $consent = $consents->get($key);
            if ($key === 'email') {
                if (! $includeEmail || $consent?->opted_out_at !== null) {
                    continue;
                }
                $address = $consent?->address ?: $student->email;
            } else {
                if ($consent === null || $consent->opted_in_at === null || $consent->opted_out_at !== null) {
                    continue;
                }
                $address = $consent->address;
            }
            if (! is_string($address) || $address === '') {
                continue;
            }

            try {
                $ref = $channel->send($address, $text);
                $this->log($orgId, $student->id, $key, $template, $dedupeKey, 'sent', $ref);

                return true;
            } catch (Throwable $e) {
                $this->log($orgId, $student->id, $key, $template, null, 'failed', null, mb_substr($e->getMessage(), 0, 200));
            }
        }

        return false;
    }

    private function log(string $orgId, string $studentId, string $channel, string $template, ?string $dedupe, string $status, ?string $ref, ?string $error = null): void
    {
        DB::table('message_log')->insert([
            'organization_id' => $orgId, 'student_id' => $studentId, 'channel' => $channel, 'template' => $template,
            'dedupe_key' => $dedupe, 'status' => $status, 'provider_ref' => $ref, 'error' => $error,
        ]);
    }
}
