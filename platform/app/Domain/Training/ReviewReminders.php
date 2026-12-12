<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Domain\Messaging\StudentMessenger;
use App\Models\Student;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

/**
 * Opcioni dnevni podsjetnik za ponavljanje: samo polaznicima koji su ga sami ukljucili (`students.review_reminder_opt_in`) i samo
 * kad imaju pitanja koja su danas na redu. Neutralna poruka, bez broja pitanja ni sadrzaja; ide kroz StudentMessenger (kanali i pristanci).
 * Jedan podsjetnik dnevno (dedupe po polazniku i datumu). Poziva se unutar tenant konteksta.
 */
final class ReviewReminders
{
    public function __construct(private readonly StudentMessenger $messenger, private readonly AuditLogger $audit) {}

    public function sendDue(string $organizationId, CarbonImmutable $now): int
    {
        $today = $now->setTimezone(config()->string('app.timezone'))->startOfDay();
        $sent = 0;

        $students = Student::query()->where('organization_id', $organizationId)->where('review_reminder_opt_in', true)->whereNotNull('user_id')
            ->whereExists(fn (Builder $q) => $q->selectRaw('1')->from('student_question_state')->whereColumn('student_question_state.student_id', 'students.id')
                ->where('student_question_state.organization_id', $organizationId)->where('student_question_state.due_on', '<=', $today->toDateString()))
            ->limit(1000)->get();

        foreach ($students as $student) {
            $sent += (int) $this->messenger->send($student, 'review_due', ['url' => route('student.tests.index')], 'review:'.$student->id.':'.$today->toDateString(), false);
        }

        return $sent;
    }

    public function setOptIn(Student $student, bool $enabled): void
    {
        $student->forceFill(['review_reminder_opt_in' => $enabled])->save();
        $this->audit->record(new AuditEvent(
            action: $enabled ? 'review_reminder.enabled' : 'review_reminder.disabled', resourceType: 'students', resourceId: $student->id,
            actorUserId: $student->user_id, actingOrganizationId: $student->organization_id,
        ));
        $this->audit->flush();
    }
}
