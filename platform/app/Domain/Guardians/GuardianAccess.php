<?php

declare(strict_types=1);

namespace App\Domain\Guardians;

use App\Domain\Billing\Plans\EntitlementService;
use App\Models\GuardianLink;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Roditeljski pristup (T-22). Veza se izdaje samo za maloljetnog polaznika (poznat datum rodjenja, < 18), uz zabiljezen pristanak
 * i rok (najvise 180 dana). Tajna se vraca jednom; u bazi je SHA-256. Pristup prestaje opozivom, istekom ili punoljetstvom polaznika.
 * Pravni osnov i granica punoljetstva po drzavi nisu potvrdjeni (advokat); ovo je preporuka za ljudski pregled.
 */
final class GuardianAccess
{
    public const int MAX_DAYS = 180;

    public const int DEFAULT_DAYS = 90;

    public const int ADULT_AGE = 18;

    public const string NOTICE_VERSION = '2026-12';

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return string pun token ('<organization>.<tajna>'), prikazuje se jednom */
    public function issue(Student $student, string $name, string $relationship, string $basis, ?string $email, User $actor, int $days = self::DEFAULT_DAYS, bool $notifyDeadlines = false): string
    {
        Gate::forUser($actor)->authorize('update', $student);
        app(EntitlementService::class)->assertFeature($student->organization_id, 'parent_access');
        if (! in_array($relationship, ['parent', 'legal_guardian'], true) || ! in_array($basis, ['written_on_file', 'in_person'], true) || trim($name) === '') {
            throw new GuardianAccessRejected('invalid');
        }
        if (! self::isMinor($student)) {
            throw new GuardianAccessRejected('not_minor');
        }
        // Obavijesti o rokovima idu samo na e-mail skrbnika koji je upisan uz zabiljezen pristanak.
        if ($notifyDeadlines && ($email === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            throw new GuardianAccessRejected('email_required');
        }

        $secret = Str::random(40);
        $link = GuardianLink::create([
            'organization_id' => $student->organization_id, 'student_id' => $student->id, 'guardian_name' => mb_substr(trim($name), 0, 120),
            'guardian_email' => $email !== null && $email !== '' ? mb_substr($email, 0, 255) : null, 'relationship' => $relationship,
            'consent_basis' => $basis, 'notify_deadlines' => $notifyDeadlines, 'notice_version' => self::NOTICE_VERSION, 'consent_recorded_by' => $actor->id,
            'token_hash' => hash('sha256', $secret), 'expires_at' => CarbonImmutable::now()->addDays(max(1, min(self::MAX_DAYS, $days))),
        ]);
        $this->record('guardian.link_created', $link, $actor->id, ['basis' => $basis, 'notify_deadlines' => $notifyDeadlines, 'relationship' => $relationship, 'expires_at' => $link->expires_at->toIso8601String()]);

        return $student->organization_id.'.'.$secret;
    }

    /** Opoziva sve aktivne veze polaznika; vraca broj opozvanih. */
    public function revokeAll(Student $student, User $actor): int
    {
        Gate::forUser($actor)->authorize('update', $student);
        $count = 0;
        foreach (GuardianLink::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->whereNull('revoked_at')->get() as $link) {
            $link->forceFill(['revoked_at' => now()])->save();
            $this->record('guardian.link_revoked', $link, $actor->id, []);
            $count++;
        }

        return $count;
    }

    /** @return array{0: string, 1: string}|null */
    public static function parseToken(string $token): ?array
    {
        [$organizationId, $secret] = array_pad(explode('.', $token, 2), 2, '');

        return Str::isUuid($organizationId) && preg_match('/^[A-Za-z0-9]{40}$/', $secret) === 1 ? [$organizationId, $secret] : null;
    }

    /** Veza za citanje (mora biti u tenant kontekstu). Null = nepostojeca, istekla, opozvana ili polaznik punoljetan. */
    public function resolve(string $organizationId, string $secret): ?GuardianLink
    {
        $link = GuardianLink::query()->where('organization_id', $organizationId)->where('token_hash', hash('sha256', $secret))->with('student')->first();
        if ($link === null || ! $link->isActive() || $link->student === null) {
            return null;
        }
        if (! self::isMinor($link->student)) {
            $link->forceFill(['revoked_at' => now()])->save();
            $this->record('guardian.link_revoked', $link, null, ['reason' => 'student_adult']);

            return null;
        }
        $link->forceFill(['last_used_at' => now()])->save();
        $this->record('guardian.viewed', $link, null, []);

        return $link;
    }

    public static function isMinor(Student $student): bool
    {
        return $student->date_of_birth !== null && $student->date_of_birth->age < self::ADULT_AGE;
    }

    /** @param array<string, mixed> $context */
    private function record(string $action, GuardianLink $link, ?string $actorId, array $context): void
    {
        $this->audit->record(new AuditEvent(
            action: $action, resourceType: 'guardian_link', resourceId: $link->id, context: ['student_id' => $link->student_id] + $context,
            actorUserId: $actorId, actingOrganizationId: $link->organization_id,
        ));
        $this->audit->flush();
    }
}
