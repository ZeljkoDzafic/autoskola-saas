<?php

declare(strict_types=1);

namespace Tests\Feature\SelfBooking;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ConsentService;
use App\Domain\Scheduling\SelfBooking\BookingRejected;
use App\Domain\Scheduling\SelfBooking\SelfBookingService;
use App\Domain\Scheduling\SelfBooking\SlotFinder;
use App\Domain\Scheduling\SelfBooking\WaitlistService;
use App\Models\BookingSetting;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\InstructorAvailability;
use App\Models\Lesson;
use App\Models\LessonWaitlistEntry;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;
use Tests\Support\FakeChannel;

final class SelfBookingTest extends DatabaseTestCase
{
    use BuildsSchool;

    private Instructor $instructor;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        // Ponedjeljak 2027-03-01 08:00 UTC; prvi slobodan termin (najava 12 h) je utorak 09:00.
        $this->now = CarbonImmutable::parse('2027-03-01 08:00:00', 'UTC');
        CarbonImmutable::setTestNow($this->now);
        config(['app.timezone' => 'UTC']);
        $this->school();
        $this->instructor = $this->instructor();
        $this->vehicle();
        foreach (range(1, 5) as $day) {
            InstructorAvailability::create(['organization_id' => $this->org->id, 'instructor_id' => $this->instructor->id, 'weekday' => $day, 'starts_time' => '09:00', 'ends_time' => '12:00']);
        }
        $this->settings(['self_booking_enabled' => true]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** @param array<string, mixed> $values */
    private function settings(array $values): BookingSetting
    {
        return BookingSetting::query()->updateOrCreate(['organization_id' => $this->org->id], $values);
    }

    private function service(): SelfBookingService
    {
        return app(SelfBookingService::class);
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse('2027-03-02 '.$time, 'UTC');
    }

    private function reason(callable $fn): string
    {
        try {
            $fn();
        } catch (BookingRejected $e) {
            return $e->reason;
        }

        return 'none';
    }

    public function test_self_booking_is_off_by_default(): void
    {
        $this->settings(['self_booking_enabled' => false]);
        [$student, $enrollment] = $this->student();

        $this->assertSame('disabled', $this->reason(fn () => $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now)));
    }

    public function test_slots_follow_availability_notice_and_horizon(): void
    {
        [, $enrollment] = $this->student();
        $slots = app(SlotFinder::class)->find($enrollment, BookingSetting::forOrganization($this->org->id), $this->now);

        $this->assertSame('2027-03-02 09:00:00', $slots[0]->startsAt->format('Y-m-d H:i:s'));
        $this->assertCount(3, array_filter($slots, fn ($s) => $s->startsAt->isSameDay($this->at('09:00'))));
        $this->assertSame([], array_filter($slots, fn ($s) => $s->startsAt < $this->now->addHours(12)));
        $this->assertSame([], array_filter($slots, fn ($s) => $s->startsAt > $this->now->addDays(30)));
        $this->assertSame([], array_filter($slots, fn ($s) => in_array($s->startsAt->dayOfWeekIso, [6, 7], true)));
    }

    public function test_booking_creates_a_scheduled_lesson_and_the_slot_is_gone(): void
    {
        [$student, $enrollment] = $this->student();
        $other = $this->student();

        $lesson = $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('10:00'), $this->now);

        $this->assertSame('scheduled', $lesson->lesson_status->value);
        $this->assertSame('student', $lesson->booked_via);
        $this->assertSame('slot_taken', $this->reason(fn () => $this->service()->book($other[0], $other[1]->id, $this->instructor->id, $this->at('10:00'), $this->now)));
        $this->assertSame('slot_taken', $this->reason(fn () => $this->service()->book($other[0], $other[1]->id, $this->instructor->id, $this->at('10:30'), $this->now)), 'unaligned overlap is not offered');
    }

    public function test_requires_approval_option_creates_pending_lesson_that_still_holds_the_slot(): void
    {
        $this->settings(['requires_approval' => true]);
        [$student, $enrollment] = $this->student();

        $lesson = $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now);

        $this->assertSame('pending_approval', $lesson->lesson_status->value);
        $slots = app(SlotFinder::class)->find($enrollment, BookingSetting::forOrganization($this->org->id), $this->now);
        $this->assertSame('2027-03-02 10:00:00', $slots[0]->startsAt->format('Y-m-d H:i:s'));
    }

    public function test_rules_notice_horizon_limit_and_package_minutes(): void
    {
        [$student, $enrollment] = $this->student(minutes: 120);

        $this->assertSame('too_soon', $this->reason(fn () => $this->service()->book($student, $enrollment->id, $this->instructor->id, CarbonImmutable::parse('2027-03-01 09:00', 'UTC'), $this->now)));
        $this->assertSame('too_far', $this->reason(fn () => $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->now->addDays(31)->setTime(9, 0), $this->now)));

        $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now);
        $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('10:00'), $this->now);
        $this->assertSame('minutes', $this->reason(fn () => $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('11:00'), $this->now)), 'package of 120 min is fully booked');

        [$s2, $e2] = $this->student();
        $this->settings(['max_active_per_student' => 1]);
        $this->service()->book($s2, $e2->id, $this->instructor->id, $this->at('11:00'), $this->now);
        $this->assertSame('limit', $this->reason(fn () => $this->service()->book($s2, $e2->id, $this->instructor->id, CarbonImmutable::parse('2027-03-03 09:00', 'UTC'), $this->now)));
    }

    public function test_consumed_minutes_reduce_the_package(): void
    {
        [$student, $enrollment] = $this->student(minutes: 60);
        Lesson::create([
            'organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $this->instructor->id,
            'vehicle_id' => $this->org->id ? Vehicle::query()->value('id') : null, 'lesson_status' => 'completed',
            'starts_at' => '2027-02-20 09:00:00+00', 'ends_at' => '2027-02-20 10:00:00+00', 'attendance_status' => 'present',
        ]);

        $this->assertSame('minutes', $this->reason(fn () => $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now)));
    }

    public function test_vehicle_category_registration_and_exam_block_slots(): void
    {
        [, $enrollmentC] = $this->student('C');
        $settings = BookingSetting::forOrganization($this->org->id);
        $this->assertSame([], app(SlotFinder::class)->find($enrollmentC, $settings, $this->now), 'no category C vehicle');

        Vehicle::query()->update(['registration_expiry' => '2027-03-02']);
        [, $enrollment] = $this->student();
        $slots = app(SlotFinder::class)->find($enrollment, $settings, $this->now);
        $this->assertSame(['2027-03-02'], array_values(array_unique(array_map(fn ($s) => $s->startsAt->format('Y-m-d'), $slots))), 'expired registration excluded after expiry day');

        Exam::create([
            'organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'student_id' => $enrollment->student_id,
            'exam_type' => 'practical', 'exam_status' => 'scheduled', 'instructor_id' => $this->instructor->id,
            'scheduled_at' => '2027-03-02 09:00:00+00',
        ]);
        $slots = app(SlotFinder::class)->find($enrollment, $settings, $this->now);
        $this->assertSame('10:00', $slots[0]->startsAt->format('H:i'));
    }

    public function test_cancel_respects_the_deadline_and_frees_the_slot(): void
    {
        [$student, $enrollment] = $this->student();
        $lesson = $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now);

        // 24 h rok: termin je za 25 h od 2027-03-01 08:00 -> ok; 2 h kasnije bi bilo 23 h -> kasno.
        $this->assertSame('too_late', $this->reason(fn () => $this->service()->cancel($student, $lesson, $this->now->addHours(2))));
        $this->service()->cancel($student, $lesson, $this->now);

        $this->assertSame('cancelled', $lesson->fresh()->lesson_status->value);
        $this->assertSame('09:00', app(SlotFinder::class)->find($enrollment, BookingSetting::forOrganization($this->org->id), $this->now)[0]->startsAt->format('H:i'));
        $this->assertSame('not_cancellable', $this->reason(fn () => $this->service()->cancel($student, $lesson->fresh(), $this->now)));
    }

    public function test_reschedule_moves_atomically_and_failure_keeps_the_original(): void
    {
        [$student, $enrollment] = $this->student();
        [$other, $otherEnrollment] = $this->student();
        $lesson = $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now);
        $this->service()->book($other, $otherEnrollment->id, $this->instructor->id, $this->at('10:00'), $this->now);

        $this->assertSame('slot_taken', $this->reason(fn () => $this->service()->reschedule($student, $lesson, $this->instructor->id, $this->at('10:00'), $this->now)));
        $this->assertSame('scheduled', $lesson->fresh()->lesson_status->value, 'failed move leaves the original lesson');

        $moved = $this->service()->reschedule($student, $lesson, $this->instructor->id, $this->at('11:00'), $this->now);
        $this->assertSame('11:00', $moved->starts_at->format('H:i'));
        $this->assertSame('cancelled', $lesson->fresh()->lesson_status->value);
    }

    public function test_student_cannot_touch_someone_elses_lesson_or_enrollment(): void
    {
        [$student, $enrollment] = $this->student();
        [$other, $otherEnrollment] = $this->student();
        $lesson = $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now);

        $this->assertSame('not_found', $this->reason(fn () => $this->service()->cancel($other, $lesson, $this->now)));
        $this->assertSame('enrollment', $this->reason(fn () => $this->service()->book($other, $enrollment->id, $this->instructor->id, $this->at('10:00'), $this->now)));
        $this->assertNotSame('none', $otherEnrollment->id);
    }

    public function test_database_exclusion_constraint_blocks_overlap_even_without_the_service(): void
    {
        [, $enrollment] = $this->student();
        $vehicleId = Vehicle::query()->value('id');
        $row = ['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $this->instructor->id, 'vehicle_id' => $vehicleId, 'lesson_status' => 'scheduled'];
        DB::table('lessons')->insert($row + ['starts_at' => '2027-03-02 09:00:00+00', 'ends_at' => '2027-03-02 10:00:00+00']);

        $this->expectException(QueryException::class);
        DB::table('lessons')->insert($row + ['starts_at' => '2027-03-02 09:30:00+00', 'ends_at' => '2027-03-02 10:30:00+00']);
    }

    public function test_cancelled_lessons_do_not_block_and_touching_boundaries_are_allowed(): void
    {
        [, $enrollment] = $this->student();
        $vehicleId = Vehicle::query()->value('id');
        $row = ['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $this->instructor->id, 'vehicle_id' => $vehicleId];
        DB::table('lessons')->insert($row + ['lesson_status' => 'cancelled', 'starts_at' => '2027-03-02 09:00:00+00', 'ends_at' => '2027-03-02 10:00:00+00']);
        DB::table('lessons')->insert($row + ['lesson_status' => 'scheduled', 'starts_at' => '2027-03-02 09:00:00+00', 'ends_at' => '2027-03-02 10:00:00+00']);
        DB::table('lessons')->insert($row + ['lesson_status' => 'scheduled', 'starts_at' => '2027-03-02 10:00:00+00', 'ends_at' => '2027-03-02 11:00:00+00']);

        $this->assertSame(3, DB::table('lessons')->count());
    }

    public function test_waitlist_notifies_matching_students_when_a_slot_is_freed(): void
    {
        $channel = new FakeChannel('telegram');
        app(ChannelRegistry::class)->fake($channel);
        [$student, $enrollment] = $this->student();
        [$waiting, $waitingEnrollment] = $this->student();
        app(ConsentService::class)->optIn($waiting, 'telegram', '555');
        $lesson = $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now);

        $this->service()->cancel($student, $lesson, $this->now);
        $this->assertSame([], $channel->sent, 'nobody is waiting yet');

        $this->service()->book($student, $enrollment->id, $this->instructor->id, $this->at('09:00'), $this->now);
        app(WaitlistService::class)->join($waiting, $waitingEnrollment->id, $this->at('08:00'), $this->at('12:00'));
        $this->service()->cancel($student, Lesson::query()->where('lesson_status', 'scheduled')->firstOrFail(), $this->now);

        $this->assertCount(1, $channel->sent);
        $this->assertSame('555', $channel->sent[0][0]);
        $this->assertSame('notified', LessonWaitlistEntry::query()->firstOrFail()->status);
    }

    public function test_portal_booking_endpoint_creates_the_lesson_for_the_signed_in_student(): void
    {
        [, $enrollment, $user] = $this->student();

        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])
            ->post('/student/zakazivanje', [
                'enrollment_id' => $enrollment->id, 'instructor_id' => $this->instructor->id, 'starts_at' => $this->at('09:00')->toIso8601String(),
            ])->assertRedirect('/student/zakazivanje');

        $this->assertSame(1, Lesson::query()->where('booked_via', 'student')->count());
        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])->get('/student/zakazivanje')->assertOk();
    }
}
