<?php

declare(strict_types=1);

namespace App\Domain\Scheduling\SelfBooking;

use App\Models\BookingSetting;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\InstructorAvailability;
use App\Models\Lesson;
use App\Models\TheoryClass;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;

/**
 * Slobodni termini iz raspolozivosti instruktora, vozila odgovarajuce kategorije (vazeca registracija),
 * uz izuzimanje zauzetih lekcija, teorijskih predavanja, ispita i termina samog polaznika.
 * Ne pise nista; konacna provjera se ponavlja pod advisory lock-om pri zakazivanju.
 */
final class SlotFinder
{
    /** Pretpostavljeno trajanje ispita pri blokiranju instruktora/vozila (nema ends_at u tabeli ispita). */
    private const int EXAM_MINUTES = 60;

    /** @return list<Slot> */
    public function find(Enrollment $enrollment, BookingSetting $settings, ?CarbonImmutable $now = null, ?string $instructorId = null, ?CarbonImmutable $only = null): array
    {
        $now ??= CarbonImmutable::now();
        $tz = (string) config('app.timezone');
        $earliest = $now->addMinutes($settings->min_notice_minutes);
        $latest = $now->addDays($settings->horizon_days);
        $length = $settings->slot_minutes;
        $orgId = $enrollment->organization_id;

        $availability = InstructorAvailability::query()->where('organization_id', $orgId)
            ->when($instructorId, fn ($q) => $q->where('instructor_id', $instructorId))
            ->get()->groupBy('instructor_id');
        if ($availability->isEmpty()) {
            return [];
        }

        $instructors = Instructor::query()->where('organization_id', $orgId)->where('status', 'active')
            ->whereIn('id', $availability->keys())->get()->keyBy('id');
        $vehicles = Vehicle::query()->where('organization_id', $orgId)->where('status', 'active')
            ->where('category', $enrollment->category)->orderBy('license_plate')->get();
        if ($vehicles->isEmpty() || $instructors->isEmpty()) {
            return [];
        }

        $busy = $this->busy($orgId, $enrollment->student_id, $earliest, $latest->addDay());
        $slots = [];

        for ($day = $earliest->setTimezone($tz)->startOfDay(); $day <= $latest->setTimezone($tz); $day = $day->addDay()) {
            foreach ($instructors as $id => $instructor) {
                foreach ($availability[$id]->where('weekday', $day->dayOfWeekIso) as $window) {
                    $end = $day->setTimeFromTimeString($window->ends_time);
                    for ($start = $day->setTimeFromTimeString($window->starts_time); $start->addMinutes($length) <= $end; $start = $start->addMinutes($length)) {
                        $stop = $start->addMinutes($length);
                        if ($start < $earliest || $stop > $latest || ($only !== null && ! $start->equalTo($only))) {
                            continue;
                        }
                        if ($this->overlaps($busy['instructor'][$id] ?? [], $start, $stop) || $this->overlaps($busy['student'], $start, $stop)) {
                            continue;
                        }
                        $vehicle = $vehicles->first(fn (Vehicle $v): bool => $v->registration_expiry->endOfDay()->gte($stop)
                            && ! $this->overlaps($busy['vehicle'][$v->id] ?? [], $start, $stop));
                        if ($vehicle === null) {
                            continue;
                        }
                        $slots[] = new Slot($id, $instructor->display_name, $vehicle->id, $start->utc(), $stop->utc());
                    }
                }
            }
        }

        usort($slots, fn (Slot $a, Slot $b): int => [$a->startsAt, $a->instructorName] <=> [$b->startsAt, $b->instructorName]);

        return $slots;
    }

    /** @return array{instructor: array<string, list<array{0: CarbonImmutable, 1: CarbonImmutable}>>, vehicle: array<string, list<array{0: CarbonImmutable, 1: CarbonImmutable}>>, student: list<array{0: CarbonImmutable, 1: CarbonImmutable}>} */
    private function busy(string $orgId, string $studentId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $busy = ['instructor' => [], 'vehicle' => [], 'student' => []];

        $lessons = Lesson::query()->where('organization_id', $orgId)->where('lesson_status', '!=', 'cancelled')
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)->with('enrollment:id,student_id')->get();
        foreach ($lessons as $lesson) {
            $busy['instructor'][$lesson->instructor_id][] = [$lesson->starts_at, $lesson->ends_at];
            $busy['vehicle'][$lesson->vehicle_id][] = [$lesson->starts_at, $lesson->ends_at];
            if ($lesson->enrollment?->student_id === $studentId) {
                $busy['student'][] = [$lesson->starts_at, $lesson->ends_at];
            }
        }

        foreach (TheoryClass::query()->where('organization_id', $orgId)->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get() as $class) {
            $busy['instructor'][$class->instructor_id][] = [$class->starts_at, $class->ends_at];
        }

        $exams = Exam::query()->where('organization_id', $orgId)->where('exam_status', 'scheduled')
            ->where('scheduled_at', '<', $to)->where('scheduled_at', '>', $from->subMinutes(self::EXAM_MINUTES))->get();
        foreach ($exams as $exam) {
            $interval = [$exam->scheduled_at, $exam->scheduled_at->addMinutes(self::EXAM_MINUTES)];
            if ($exam->instructor_id !== null) {
                $busy['instructor'][$exam->instructor_id][] = $interval;
            }
            if ($exam->vehicle_id !== null) {
                $busy['vehicle'][$exam->vehicle_id][] = $interval;
            }
            if ($exam->student_id === $studentId) {
                $busy['student'][] = $interval;
            }
        }

        return $busy;
    }

    /** @param list<array{0: CarbonImmutable, 1: CarbonImmutable}> $intervals */
    private function overlaps(array $intervals, CarbonImmutable $start, CarbonImmutable $stop): bool
    {
        foreach ($intervals as [$from, $to]) {
            if ($from < $stop && $to > $start) {
                return true;
            }
        }

        return false;
    }
}
