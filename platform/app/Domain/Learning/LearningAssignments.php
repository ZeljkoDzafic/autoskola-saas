<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningAssignment;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonInterface;

/** Dodjela obaveznih tema polazniku (skola, instruktor). Dodjela je idempotentna po paru polaznik + tema; audituje se. */
final class LearningAssignments
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function assign(Student $student, LearningLesson $lesson, User $by, ?CarbonInterface $dueOn = null, ?string $note = null): LearningAssignment
    {
        $assignment = LearningAssignment::query()->updateOrCreate(
            ['organization_id' => $student->organization_id, 'student_id' => $student->id, 'lesson_id' => $lesson->id],
            ['assigned_by' => $by->id, 'due_on' => $dueOn?->toDateString(), 'note' => $note !== null ? mb_substr($note, 0, 200) : null],
        );
        $this->audit->record(new AuditEvent(
            action: 'learning.assigned', resourceType: 'learning_assignment', resourceId: $assignment->id,
            context: ['lesson_id' => $lesson->id, 'student_id' => $student->id, 'due_on' => $dueOn?->toDateString()],
            actorUserId: $by->id, actingOrganizationId: $student->organization_id,
        ));
        $this->audit->flush();

        return $assignment;
    }

    /** Dodjeljuje sve objavljene teme kursa; vraca broj dodijeljenih tema. */
    public function assignCourse(Student $student, LearningCourse $course, User $by, ?CarbonInterface $dueOn = null): int
    {
        $count = 0;
        foreach (LearningScope::publishedLessons()->where('course_id', $course->id)->get() as $lesson) {
            $this->assign($student, $lesson, $by, $dueOn);
            $count++;
        }

        return $count;
    }
}
