<?php

declare(strict_types=1);

namespace App\Domain\Scheduling\SelfBooking;

use App\Domain\Messaging\StudentMessenger;
use App\Models\BookingSetting;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonWaitlistEntry;
use App\Models\Student;
use Carbon\CarbonImmutable;

/** Lista cekanja: polaznik trazi prozor kada nema slobodnih termina; otkazani termin obavjestava prve u redu. */
final class WaitlistService
{
    public const int NOTIFY_LIMIT = 3;

    public function __construct(private readonly StudentMessenger $messenger) {}

    public function join(Student $student, string $enrollmentId, CarbonImmutable $from, CarbonImmutable $to, ?string $instructorId = null): LessonWaitlistEntry
    {
        $settings = BookingSetting::forOrganization($student->organization_id);
        if (! $settings->self_booking_enabled || ! $settings->waitlist_enabled) {
            throw new BookingRejected('disabled');
        }
        $enrollment = Enrollment::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->where('status', 'active')->find($enrollmentId) ?? throw new BookingRejected('enrollment');
        if ($to <= $from || $to < CarbonImmutable::now()) {
            throw new BookingRejected('window');
        }

        return LessonWaitlistEntry::query()->firstOrCreate([
            'organization_id' => $student->organization_id, 'enrollment_id' => $enrollment->id, 'student_id' => $student->id,
            'instructor_id' => $instructorId, 'window_from' => $from, 'window_to' => $to, 'status' => 'waiting',
        ]);
    }

    /** Poziva se kada se termin oslobodi; vraca broj obavijestenih. */
    public function slotFreed(Lesson $lesson): int
    {
        $settings = BookingSetting::forOrganization($lesson->organization_id);
        if (! $settings->waitlist_enabled) {
            return 0;
        }

        $entries = LessonWaitlistEntry::query()->where('organization_id', $lesson->organization_id)->where('status', 'waiting')
            ->where('window_from', '<=', $lesson->starts_at)->where('window_to', '>=', $lesson->ends_at)
            ->where(fn ($q) => $q->whereNull('instructor_id')->orWhere('instructor_id', $lesson->instructor_id))
            ->whereHas('enrollment', fn ($q) => $q->where('category', $lesson->vehicle->category)->where('status', 'active'))
            ->where('student_id', '!=', $lesson->enrollment->student_id)
            ->orderBy('created_at')->limit(self::NOTIFY_LIMIT)->get();

        foreach ($entries as $entry) {
            $entry->forceFill(['status' => 'notified', 'notified_at' => now()])->save();
            $student = Student::query()->where('organization_id', $entry->organization_id)->find($entry->student_id);
            if ($student !== null) {
                $this->messenger->send($student, 'waitlist_slot', ['time' => $lesson->starts_at->setTimezone((string) config('app.timezone'))->format('d.m.Y. H:i')]);
            }
        }

        return $entries->count();
    }
}
