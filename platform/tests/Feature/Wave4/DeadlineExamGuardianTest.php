<?php

declare(strict_types=1);

namespace Tests\Feature\Wave4;

use App\Domain\Deadlines\DeadlineService;
use App\Domain\Guardians\GuardianAccess;
use App\Domain\Guardians\GuardianAccessRejected;
use App\Domain\Scheduling\StudentCalendar;
use App\Mail\GuardianDeadlineNotice;
use App\Models\Exam;
use App\Models\StudentDeadline;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class DeadlineExamGuardianTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function exam(string $studentId, string $enrollmentId, string $at, string $type = 'theory'): Exam
    {
        return Exam::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollmentId, 'student_id' => $studentId, 'exam_type' => $type, 'exam_status' => 'scheduled', 'scheduled_at' => $at]);
    }

    public function test_deadline_linked_to_exam_takes_its_date_follows_moves_and_closes_when_exam_is_held(): void
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        $exam = $this->exam($student->id, $enrollment->id, '2027-05-10 09:00:00');

        $deadline = StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'theory_exam', 'exam_id' => $exam->id, 'due_on' => '2020-01-01']);
        $this->assertSame('2027-05-10', $deadline->fresh()->due_on->toDateString(), 'the exam date wins over a typed date');

        $deadline->forceFill(['school_notified_level' => 'soon'])->save();
        $exam->update(['scheduled_at' => '2027-05-14 09:00:00']);
        $moved = $deadline->fresh();
        $this->assertSame('2027-05-14', $moved->due_on->toDateString());
        $this->assertNull($moved->school_notified_level, 'a moved date resets the school notice');
        $this->assertNull($moved->done_at);

        $exam->update(['exam_status' => 'passed']);
        $this->assertNotNull($deadline->fresh()->done_at, 'a held exam closes the linked deadline');
    }

    public function test_exam_linked_deadline_is_not_duplicated_in_the_ics_and_free_deadlines_are_all_day_events(): void
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        $student->forceFill(['locale' => 'bs'])->save();
        $exam = $this->exam($student->id, $enrollment->id, now()->addDays(10)->toDateTimeString());
        $linked = StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'theory_exam', 'exam_id' => $exam->id, 'due_on' => today()]);
        $medical = StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'medical', 'due_on' => now()->addDays(20)->toDateString()]);
        $docs = StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'document', 'due_on' => now()->addDays(25)->toDateString()]);
        StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'enrollment', 'due_on' => now()->addDays(5)->toDateString(), 'done_at' => now()]);

        $ics = StudentCalendar::render($student->fresh());

        $this->assertStringNotContainsString('deadline-'.$linked->id, $ics);
        $this->assertStringContainsString('UID:deadline-'.$medical->id.'@vozacka.net', $ics);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:'.now()->addDays(20)->format('Ymd'), $ics);
        $this->assertStringContainsString('UID:deadline-'.$docs->id.'@vozacka.net', $ics);
        $this->assertStringNotContainsString('Ljekarsko', $ics, 'sensitive types are never named in a third-party calendar');
        $this->assertStringContainsString('SUMMARY:Rok', $ics);
        $this->assertSame(2, substr_count($ics, 'DTEND;VALUE=DATE:'));
    }

    private function minorWithGuardian(bool $notify = true, ?string $email = 'roditelj@example.test'): array
    {
        $this->school();
        [$student] = $this->student();
        $student->forceFill(['date_of_birth' => now()->subYears(16), 'locale' => 'bs'])->save();
        app(GuardianAccess::class)->issue($student->fresh(), 'Majka', 'parent', 'written_on_file', $email, $this->staff(), 60, $notify);

        return [$student->fresh()];
    }

    public function test_guardian_gets_one_neutral_email_per_deadline_only_with_consent(): void
    {
        Mail::fake();
        [$student] = $this->minorWithGuardian();
        $deadline = StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'medical', 'due_on' => now()->addDays(5)->toDateString()]);
        StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'document', 'due_on' => now()->addDays(40)->toDateString()]);
        $service = app(DeadlineService::class);

        $this->assertSame(1, $service->notifyGuardians($this->org->id, CarbonImmutable::now()));
        Mail::assertSent(GuardianDeadlineNotice::class, function (GuardianDeadlineNotice $mail) use ($student, $deadline): bool {
            $text = $mail->render();

            return $mail->hasTo('roditelj@example.test') && str_contains($text, $student->first_name) && str_contains($text, $deadline->due_on->format('d.m.Y.'))
                && ! str_contains(mb_strtolower($text), 'ljekar') && ! str_contains($text, 'medical');
        });
        $this->assertSame(0, $service->notifyGuardians($this->org->id, CarbonImmutable::now()), 'once per deadline');

        $deadline->update(['due_on' => now()->addDays(6)->toDateString()]);
        $this->assertSame(1, $service->notifyGuardians($this->org->id, CarbonImmutable::now()), 'a moved date is notified again');
    }

    public function test_no_guardian_email_without_consent_revocation_or_adulthood(): void
    {
        Mail::fake();
        [$student] = $this->minorWithGuardian(notify: false);
        $deadline = StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'document', 'due_on' => now()->addDays(3)->toDateString()]);
        $this->assertSame(0, app(DeadlineService::class)->notifyGuardians($this->org->id, CarbonImmutable::now()), 'no consent flag recorded');

        app(GuardianAccess::class)->issue($student, 'Otac', 'parent', 'in_person', 'otac@example.test', $this->staff(), 30, true);
        $student->forceFill(['date_of_birth' => now()->subYears(19)])->save();
        $this->assertSame(0, app(DeadlineService::class)->notifyGuardians($this->org->id, CarbonImmutable::now()), 'adult learner');

        $student->forceFill(['date_of_birth' => now()->subYears(16)])->save();
        app(GuardianAccess::class)->revokeAll($student->fresh(), $this->staff());
        $this->assertSame(0, app(DeadlineService::class)->notifyGuardians($this->org->id, CarbonImmutable::now()), 'revoked');
        $this->assertNull($deadline->fresh()->guardian_notified_at);
        Mail::assertNothingSent();
    }

    public function test_notice_consent_requires_a_valid_email(): void
    {
        $this->school();
        [$student] = $this->student();
        $student->forceFill(['date_of_birth' => now()->subYears(15)])->save();

        $this->expectException(GuardianAccessRejected::class);
        app(GuardianAccess::class)->issue($student->fresh(), 'Majka', 'parent', 'written_on_file', null, $this->staff(), 30, true);
    }

    public function test_command_runs_guardian_notices_only_behind_their_flag(): void
    {
        $this->artisan('deadlines:notify')->expectsOutputToContain('disabled')->assertSuccessful();
        config(['reminders.deadlines.guardian_emails' => true, 'mail.default' => 'smtp']);
        Mail::fake();
        [$student] = $this->minorWithGuardian();
        StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'document', 'due_on' => now()->addDays(2)->toDateString()]);
        $this->artisan('deadlines:notify')->expectsOutputToContain('Deadline notices sent: 1')->assertSuccessful();
        Mail::assertSent(GuardianDeadlineNotice::class, 1);
    }
}
