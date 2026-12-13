<?php

declare(strict_types=1);

namespace Tests\Feature\Wave4;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ConsentService;
use App\Domain\Messaging\ReminderService;
use App\Domain\Reports\InstructorRiskNotifier;
use App\Domain\Training\ReviewReminders;
use App\Mail\InstructorRiskNotice;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\TestAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;
use Tests\Support\FakeChannel;

final class InstructorRiskAndReviewReminderTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function lesson(string $enrollmentId, string $instructorId, string $vehicleId, string $start): void
    {
        DB::table('lessons')->insert(['organization_id' => $this->org->id, 'enrollment_id' => $enrollmentId, 'instructor_id' => $instructorId, 'vehicle_id' => $vehicleId,
            'lesson_status' => 'scheduled', 'starts_at' => $start, 'ends_at' => CarbonImmutable::parse($start)->addMinutes(45)]);
    }

    public function test_instructor_is_told_once_per_window_about_only_their_students_at_risk(): void
    {
        Mail::fake();
        $this->school();
        $now = CarbonImmutable::parse('2027-03-15 07:30:00', 'UTC');
        $mine = $this->instructor('Moj', true);
        $other = $this->instructor('Drugi', true);
        $vehicle = $this->vehicle();
        [$stale, $staleEnrollment] = $this->student();
        [, $foreignEnrollment] = $this->student();
        $this->lesson($staleEnrollment->id, $mine->id, $vehicle->id, '2027-03-01 08:00:00+00');
        $this->lesson($foreignEnrollment->id, $other->id, $vehicle->id, '2027-03-02 08:00:00+00');
        $notifier = app(InstructorRiskNotifier::class);

        $this->assertSame(2, $notifier->run($this->org->id, $now), 'each instructor gets one mail for their own students');
        Mail::assertSent(InstructorRiskNotice::class, function (InstructorRiskNotice $m) use ($mine, $stale): bool {
            return $m->hasTo($mine->user->email) && count($m->students) === 1 && $m->students[0]['name'] === $stale->full_name && str_contains($m->render(), $stale->full_name);
        });

        $this->assertSame(0, $notifier->run($this->org->id, $now->addDays(3)), 'same student is not repeated within the notice window');
        $this->assertSame(2, $notifier->run($this->org->id, $now->addDays(15)), 'and is reminded after the window');
    }

    public function test_instructor_without_linked_students_or_after_activity_gets_nothing_and_command_is_flagged(): void
    {
        Mail::fake();
        $this->school();
        $instructor = $this->instructor('Moj', true);
        $vehicle = $this->vehicle();
        [$student, $enrollment] = $this->student();
        $bank = QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'S']);
        TestAttempt::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'question_bank_id' => $bank->id, 'status' => 'completed', 'mode' => 'practice', 'score' => 1, 'max_score' => 1, 'started_at' => now(), 'finished_at' => now()]);
        $this->lesson($enrollment->id, $instructor->id, $vehicle->id, now()->subDays(3)->toDateTimeString());

        $this->assertSame(0, app(InstructorRiskNotifier::class)->run($this->org->id), 'a learner who practised recently is not at risk');
        $this->artisan('instructors:notify-risk')->expectsOutputToContain('disabled')->assertSuccessful();
        Mail::assertNothingSent();
    }

    private function dueState(string $studentId): void
    {
        $bank = QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'S']);
        $q = Question::create(['organization_id' => $this->org->id, 'question_bank_id' => $bank->id, 'category' => 'B', 'area' => 'Z', 'question_text' => 'P', 'correct_answer' => 'T']);
        DB::table('student_question_state')->insert(['organization_id' => $this->org->id, 'student_id' => $studentId, 'question_id' => $q->id, 'box' => 1, 'due_on' => '2027-03-01', 'last_correct' => false]);
    }

    public function test_daily_review_reminder_is_opt_in_neutral_deduped_and_only_when_questions_are_due(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        [$other] = $this->student();
        $channel = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($channel);
        app(ConsentService::class)->optIn($student, 'viber', 'v-1');
        app(ConsentService::class)->optIn($other, 'viber', 'v-2');
        $this->dueState($student->id);
        $this->dueState($other->id);
        $service = app(ReminderService::class);
        $at = fn (string $time) => CarbonImmutable::parse($time, 'UTC');

        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-02 09:00')), 'nobody opted in to the reminder');

        app(ReviewReminders::class)->setOptIn($student, true);
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-03-02 09:00')), 'only the learner who opted in');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-02 09:30')), 'one per day');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-02 03:00')), 'not at night');
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-03-03 09:00')), 'next day again');
        $this->assertSame('v-1', $channel->sent[0][0]);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'review_reminder.enabled', 'resource_id' => $student->id]);

        app(ReviewReminders::class)->setOptIn($student, false);
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-04 09:00')));
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'review_reminder.disabled']);
        $this->assertNotNull($user);
    }

    public function test_student_can_toggle_the_reminder_from_the_tests_page(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id]);

        $this->get('/student/testovi')->assertOk()->assertSee(__('wave4.review_reminder.title'));
        $this->post('/student/testovi/podsjetnik', ['enabled' => 1])->assertRedirect(route('student.tests.index'));
        $this->assertTrue($student->fresh()->review_reminder_opt_in);
        $this->post('/student/testovi/podsjetnik', ['enabled' => 0])->assertRedirect();
        $this->assertFalse($student->fresh()->review_reminder_opt_in);
        $this->post('/student/testovi/podsjetnik', [])->assertSessionHasErrors('enabled');
    }
}
