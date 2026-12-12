<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Domain\Billing\Installments\InstallmentReminders;
use App\Domain\Deadlines\DeadlineService;
use App\Domain\Training\ReviewReminders;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\MarketingConsent;
use App\Models\Student;
use App\Models\TheoryClassAttendee;
use App\Support\Cast;
use Carbon\CarbonImmutable;

/**
 * Podsjetnici na termin vožnje, ispit, predavanje, rokove polaznika i rate kroz opt-in kanale. Idempotentno: dedupe_key sprjecava
 * dvostruko slanje za isti termin i vrijeme (pomjeren termin dobija novi podsjetnik).
 * E-mail podsjetnik za termine vožnje salje postojeca komanda `lessons:send-reminders`, pa se ovdje preskace.
 * Poziva se unutar tenant konteksta (RLS varijabla postavljena).
 */
final class ReminderService
{
    public function __construct(private readonly StudentMessenger $messenger, private readonly DeadlineService $deadlines, private readonly InstallmentReminders $installments, private readonly ReviewReminders $reviews) {}

    public function sendDue(string $organizationId, ?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $until = $now->addHours(Cast::config('messaging.reminder_hours_before', 24));
        $tz = config()->string('app.timezone');
        $format = static fn (CarbonImmutable $t): string => $t->setTimezone($tz)->format('d.m.Y. H:i');
        $sent = 0;

        $lessons = Lesson::query()->where('organization_id', $organizationId)->where('lesson_status', 'scheduled')
            ->where('starts_at', '>', $now)->where('starts_at', '<=', $until)->with('enrollment.student')->limit(500)->get();
        foreach ($lessons as $lesson) {
            $student = $lesson->enrollment?->student;
            $sent += (int) ($student !== null && $this->messenger->send($student, 'lesson', ['time' => $format($lesson->starts_at)], 'lesson:'.$lesson->id.':'.$lesson->starts_at->timestamp, false));
        }

        $exams = Exam::query()->where('organization_id', $organizationId)->where('exam_status', 'scheduled')
            ->where('scheduled_at', '>', $now)->where('scheduled_at', '<=', $until)->limit(500)->get();
        foreach ($exams as $exam) {
            $student = Student::query()->where('organization_id', $organizationId)->find($exam->student_id);
            $sent += (int) ($student !== null && $this->messenger->send($student, 'exam_'.$exam->exam_type->value, ['time' => $format($exam->scheduled_at)], 'exam:'.$exam->id.':'.$exam->scheduled_at->timestamp, true, MarketingConsent::PURPOSE_EXAM_MESSAGES));
        }

        $attendees = TheoryClassAttendee::query()->where('organization_id', $organizationId)
            ->whereHas('theoryClass', fn ($q) => $q->where('starts_at', '>', $now)->where('starts_at', '<=', $until))
            ->with('theoryClass')->limit(1000)->get();
        foreach ($attendees as $attendee) {
            $student = Student::query()->where('organization_id', $organizationId)->find($attendee->student_id);
            $class = $attendee->theoryClass;
            $sent += (int) ($student !== null && $this->messenger->send($student, 'theory', ['time' => $format($class->starts_at), 'title' => $class->title], 'theory:'.$class->id.':'.$student->id.':'.$class->starts_at->timestamp));
        }

        // Rokovi polaznika i rate: samo u dnevnom satnom prozoru (config reminders.send_*_hour), kroz iste kanale i pristanke.
        if ($this->inSendingWindow($now)) {
            $sent += $this->deadlines->remindStudents($organizationId, $now);
            $sent += $this->installments->sendDue($organizationId, $now);
            $sent += $this->reviews->sendDue($organizationId, $now);
        }

        return $sent;
    }

    private function inSendingWindow(CarbonImmutable $now): bool
    {
        $hour = (int) $now->setTimezone(config()->string('app.timezone'))->format('G');

        return $hour >= Cast::config('reminders.send_from_hour', 8) && $hour < Cast::config('reminders.send_until_hour', 20);
    }
}
