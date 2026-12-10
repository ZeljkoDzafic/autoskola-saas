<?php

declare(strict_types=1);

namespace App\Domain\Privacy;

use App\Models\MarketingConsent;
use App\Models\Student;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Jedina tacka upisa marketinskog pristanka (B2): zasebno od opt-in-a kanala (SMS/Viber/Telegram). Davanje je idempotentno (postojeci aktivan
 * pristanak se vraca), opoziv je odmah efektivan i cuva istoriju, a svaki upis ima audit. Poziva se u tenant kontekstu skole polaznika.
 * Pravni osnov i tekst obavijesti nisu potvrdjeni (advokat); `notice_version` biljezi koji je tekst prihvacen.
 */
final class MarketingConsentService
{
    /** Verzija teksta obavijesti po namjeni (lang `privacy.consent.<purpose>`); mijenja se kad se promijeni tekst koji polaznik prihvata. */
    public const array NOTICE_VERSIONS = [MarketingConsent::PURPOSE_EXAM_MESSAGES => 'exam-v1'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function grant(Student $student, string $source, string $purpose = MarketingConsent::PURPOSE_EXAM_MESSAGES, ?string $actorId = null): MarketingConsent
    {
        if (! in_array($source, [MarketingConsent::SOURCE_PORTAL, MarketingConsent::SOURCE_SCHOOL], true) || ! isset(self::NOTICE_VERSIONS[$purpose])) {
            throw new InvalidArgumentException('consent');
        }
        $existing = $this->active($student, $purpose);
        if ($existing instanceof MarketingConsent) {
            return $existing;
        }
        $consent = MarketingConsent::create([
            'organization_id' => $student->organization_id, 'student_id' => $student->id, 'purpose' => $purpose, 'source' => $source,
            'notice_version' => self::NOTICE_VERSIONS[$purpose], 'recorded_by_user_id' => $actorId ?? auth()->id(), 'granted_at' => CarbonImmutable::now(),
        ]);
        $this->record('marketing_consent.granted', $consent, $actorId);

        return $consent;
    }

    public function revoke(Student $student, string $purpose = MarketingConsent::PURPOSE_EXAM_MESSAGES, ?string $actorId = null): bool
    {
        $consent = $this->active($student, $purpose);
        if (! $consent instanceof MarketingConsent) {
            return false;
        }
        $consent->forceFill(['revoked_at' => CarbonImmutable::now(), 'revoked_by_user_id' => $actorId ?? auth()->id()])->save();
        $this->record('marketing_consent.revoked', $consent, $actorId);

        return true;
    }

    public function active(Student $student, string $purpose = MarketingConsent::PURPOSE_EXAM_MESSAGES): ?MarketingConsent
    {
        return MarketingConsent::query()->active()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->where('purpose', $purpose)->first();
    }

    public function isActive(Student $student, string $purpose): bool
    {
        return $this->active($student, $purpose) instanceof MarketingConsent;
    }

    private function record(string $action, MarketingConsent $consent, ?string $actorId): void
    {
        $this->audit->record(new AuditEvent(
            action: $action, resourceType: 'marketing_consent', resourceId: $consent->id,
            context: ['purpose' => $consent->purpose, 'source' => $consent->source, 'notice_version' => $consent->notice_version, 'student_id' => $consent->student_id],
            actorUserId: $actorId ?? (auth()->id() !== null ? (string) auth()->id() : null), actingOrganizationId: $consent->organization_id,
        ));
        $this->audit->flush();
    }
}
