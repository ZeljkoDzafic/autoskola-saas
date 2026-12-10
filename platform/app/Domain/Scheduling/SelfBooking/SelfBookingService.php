<?php

declare(strict_types=1);

namespace App\Domain\Scheduling\SelfBooking;

use App\Domain\Billing\Plans\EntitlementService;
use App\Enums\LessonStatus;
use App\Models\BookingSetting;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonWaitlistEntry;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Samozakazivanje, otkazivanje i pomjeranje termina vožnje od strane polaznika.
 *
 * Svaka mutacija: transakcija + advisory lock po organizaciji (isti kljuc kao SaveClass), ponovna provjera
 * slota, a DB exclusion constraint je posljednja linija ako dva zahtjeva ipak stignu istovremeno.
 */
final class SelfBookingService
{
    public function __construct(private readonly SlotFinder $slots, private readonly WaitlistService $waitlist) {}

    public function book(Student $student, string $enrollmentId, string $instructorId, CarbonImmutable $startsAt, ?CarbonImmutable $now = null): Lesson
    {
        $now ??= CarbonImmutable::now();

        return $this->guarded($student->organization_id, fn (): Lesson => $this->create($student, $enrollmentId, $instructorId, $startsAt, $now, null));
    }

    public function cancel(Student $student, Lesson $lesson, ?CarbonImmutable $now = null): void
    {
        $now ??= CarbonImmutable::now();

        $this->guarded($student->organization_id, function () use ($student, $lesson, $now): void {
            $this->cancelOwned($student, $lesson->id, $now);
        });
    }

    /** Pomjeranje = otkazivanje starog + zakazivanje novog u jednoj transakciji (isti rok kao otkazivanje). */
    public function reschedule(Student $student, Lesson $lesson, string $instructorId, CarbonImmutable $startsAt, ?CarbonImmutable $now = null): Lesson
    {
        $now ??= CarbonImmutable::now();

        return $this->guarded($student->organization_id, function () use ($student, $lesson, $instructorId, $startsAt, $now): Lesson {
            $old = $this->cancelOwned($student, $lesson->id, $now);

            return $this->create($student, $old->enrollment_id, $instructorId, $startsAt, $now, $old);
        });
    }

    private function create(Student $student, string $enrollmentId, string $instructorId, CarbonImmutable $startsAt, CarbonImmutable $now, ?Lesson $replacing): Lesson
    {
        $orgId = $student->organization_id;
        $settings = BookingSetting::forOrganization($orgId);
        if (! $settings->self_booking_enabled) {
            throw new BookingRejected('disabled');
        }
        if (! app(EntitlementService::class)->hasFeature($orgId, 'self_booking')) {
            throw new BookingRejected('plan');
        }

        $enrollment = Enrollment::query()->where('organization_id', $orgId)->where('student_id', $student->id)
            ->where('status', 'active')->find($enrollmentId) ?? throw new BookingRejected('enrollment');

        $active = Lesson::query()->where('organization_id', $orgId)
            ->whereIn('lesson_status', ['scheduled', 'pending_approval'])->where('starts_at', '>', $now)
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id));
        if ((clone $active)->count() >= $settings->max_active_per_student) {
            throw new BookingRejected('limit');
        }

        if ($enrollment->training_minutes !== null) {
            $booked = (int) (clone $active)->where('enrollment_id', $enrollment->id)
                ->sum(DB::raw('ceil(extract(epoch from ends_at - starts_at) / 60)'));
            $consumed = (int) Enrollment::query()->withTrainingBalance($orgId)->whereKey($enrollment->id)->value('consumed_minutes');
            if ($enrollment->training_minutes - $consumed - $booked < $settings->slot_minutes) {
                throw new BookingRejected('minutes');
            }
        }

        if ($startsAt < $now->addMinutes($settings->min_notice_minutes)) {
            throw new BookingRejected('too_soon');
        }
        if ($startsAt > $now->addDays($settings->horizon_days)) {
            throw new BookingRejected('too_far');
        }

        $slot = $this->slots->find($enrollment, $settings, $now, $instructorId, $startsAt)[0] ?? throw new BookingRejected('slot_taken');

        try {
            $lesson = Lesson::create([
                'organization_id' => $orgId,
                'enrollment_id' => $enrollment->id,
                'instructor_id' => $slot->instructorId,
                'vehicle_id' => $slot->vehicleId,
                'lesson_status' => $settings->requires_approval ? LessonStatus::PendingApproval->value : LessonStatus::Scheduled->value,
                'starts_at' => $slot->startsAt,
                'ends_at' => $slot->endsAt,
                'booked_via' => 'student',
            ]);
        } catch (QueryException $e) {
            throw $e->getCode() === '23P01' ? new BookingRejected('slot_taken') : $e;
        }

        LessonWaitlistEntry::query()->where('organization_id', $orgId)->where('enrollment_id', $enrollment->id)
            ->whereIn('status', ['waiting', 'notified'])->where('window_from', '<=', $slot->startsAt)->where('window_to', '>=', $slot->endsAt)
            ->update(['status' => 'fulfilled']);

        return $lesson;
    }

    private function cancelOwned(Student $student, string $lessonId, CarbonImmutable $now): Lesson
    {
        $settings = BookingSetting::forOrganization($student->organization_id);
        $lesson = Lesson::query()->where('organization_id', $student->organization_id)->whereKey($lessonId)
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))
            ->lockForUpdate()->first() ?? throw new BookingRejected('not_found');

        if (! in_array($lesson->lesson_status, [LessonStatus::Scheduled, LessonStatus::PendingApproval], true)) {
            throw new BookingRejected('not_cancellable');
        }
        if ($lesson->starts_at < $now->addHours($settings->cancel_notice_hours)) {
            throw new BookingRejected('too_late');
        }

        $lesson->forceFill([
            'lesson_status' => LessonStatus::Cancelled->value, 'cancelled_at' => $now,
            'cancelled_by' => auth()->id(), 'cancel_reason' => 'student',
        ])->save();

        $this->waitlist->slotFreed($lesson);

        return $lesson;
    }

    private function guarded(string $organizationId, callable $work): mixed
    {
        return DB::transaction(function () use ($organizationId, $work): mixed {
            DB::selectOne('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['training-schedule:'.$organizationId]);

            return $work();
        });
    }
}
