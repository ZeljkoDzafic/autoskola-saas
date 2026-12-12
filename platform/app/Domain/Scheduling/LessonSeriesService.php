<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use App\Domain\Scheduling\SelfBooking\WaitlistService;
use App\Enums\LessonStatus;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\LessonSeries;
use App\Models\TheoryClass;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Serija termina voznje ("utorak i cetvrtak u 17:00 narednih 4 sedmice"): osoblje kreira seriju u jednom koraku; svaki termin se
 * provjerava za instruktora, vozilo, polaznika, ispite i predavanja pod istim advisory lock-om kao SaveClass (DB exclusion constraint je
 * zadnja linija). Termini koji se sudaraju se preskacu i vracaju u izvjestaju. Ako upis ima paket minuta, serija staje kad se paket
 * potrosi (ukljucujuci vec zakazane termine); otkazani termin vraca minute po postojecem pravilu. Raspored je interna stvar skole.
 */
final class LessonSeriesService
{
    public const int MAX_WEEKS = 26;

    public const int MAX_LESSONS = 60;

    public function __construct(private readonly AuditLogger $audit, private readonly WaitlistService $waitlist) {}

    /**
     * @param  list<int>  $weekdays  ISO dani 1 (ponedjeljak) do 7
     * @return array{series: LessonSeries, created: list<Lesson>, skipped: list<array{starts_at: CarbonImmutable, reason: string}>, truncated: bool}
     */
    public function create(Enrollment $enrollment, string $instructorId, string $vehicleId, CarbonImmutable $startDate, string $time, int $durationMinutes, int $weeks, array $weekdays, User $actor): array
    {
        $organizationId = $enrollment->organization_id;
        if (! Gate::forUser($actor)->allows('create', Lesson::class)) {
            throw new AuthorizationException;
        }
        $weekdays = array_values(array_unique(array_filter($weekdays, static fn (int $d): bool => $d >= 1 && $d <= 7)));
        sort($weekdays);
        if ($weekdays === [] || $weeks < 1 || $weeks > self::MAX_WEEKS || $durationMinutes < 15 || $durationMinutes > 240 || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) !== 1) {
            throw new LessonSeriesRejected('invalid');
        }
        if (! Instructor::query()->where('organization_id', $organizationId)->where('status', 'active')->whereKey($instructorId)->exists()) {
            throw new LessonSeriesRejected('instructor');
        }
        $vehicle = Vehicle::query()->where('organization_id', $organizationId)->where('status', 'active')->whereKey($vehicleId)->first();
        if ($vehicle === null || $vehicle->category !== $enrollment->category) {
            throw new LessonSeriesRejected('vehicle');
        }
        if ($enrollment->status !== 'active') {
            throw new LessonSeriesRejected('enrollment');
        }

        $tz = config()->string('app.timezone');
        $starts = [];
        $first = $startDate->setTimezone($tz)->startOfDay();
        $weekStart = $first->startOfWeek();
        for ($w = 0; $w < $weeks; $w++) {
            foreach ($weekdays as $day) {
                $local = $weekStart->addWeeks($w)->addDays($day - 1)->setTimeFromTimeString($time);
                if ($local->startOfDay()->gte($first)) {
                    $starts[] = $local;
                }
            }
        }
        if ($starts === []) {
            throw new LessonSeriesRejected('invalid');
        }
        $truncated = count($starts) > self::MAX_LESSONS;
        $starts = array_slice($starts, 0, self::MAX_LESSONS);

        return DB::transaction(function () use ($enrollment, $instructorId, $vehicle, $starts, $durationMinutes, $weeks, $weekdays, $actor, $organizationId, $truncated): array {
            DB::selectOne('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['training-schedule:'.$organizationId]);

            $remaining = null;
            if ($enrollment->training_minutes !== null) {
                $consumed = Cast::int(Enrollment::query()->withTrainingBalance($organizationId)->whereKey($enrollment->id)->value('consumed_minutes'));
                $booked = Cast::int(Lesson::query()->where('organization_id', $organizationId)->where('enrollment_id', $enrollment->id)
                    ->whereIn('lesson_status', ['scheduled', 'pending_approval'])->where('starts_at', '>', now())
                    ->sum(DB::raw('ceil(extract(epoch from ends_at - starts_at) / 60)')));
                $remaining = max(0, Cast::int($enrollment->training_minutes) - $consumed - $booked);
            }

            $series = LessonSeries::create([
                'organization_id' => $organizationId, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructorId, 'vehicle_id' => $vehicle->id,
                'first_starts_at' => $starts[0]->utc(), 'duration_minutes' => $durationMinutes, 'weeks' => $weeks,
                'weekdays' => '{'.implode(',', $weekdays).'}', 'created_by' => $actor->id,
            ]);

            $created = [];
            $skipped = [];
            foreach ($starts as $local) {
                $start = $local->utc();
                $end = $start->addMinutes($durationMinutes);
                if ($start->isPast()) {
                    $skipped[] = ['starts_at' => $start, 'reason' => 'past'];

                    continue;
                }
                if ($remaining !== null && $remaining < $durationMinutes) {
                    $skipped[] = ['starts_at' => $start, 'reason' => 'package'];
                    $truncated = true;

                    continue;
                }
                if ($vehicle->registration_expiry->endOfDay()->lt($end)) {
                    $skipped[] = ['starts_at' => $start, 'reason' => 'vehicle_registration'];

                    continue;
                }
                $conflict = $this->conflict($organizationId, $enrollment, $instructorId, $vehicle->id, $start, $end);
                if ($conflict !== null) {
                    $skipped[] = ['starts_at' => $start, 'reason' => $conflict];

                    continue;
                }
                try {
                    $created[] = DB::transaction(fn (): Lesson => Lesson::create([
                        'organization_id' => $organizationId, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructorId, 'vehicle_id' => $vehicle->id,
                        'lesson_status' => LessonStatus::Scheduled->value, 'starts_at' => $start, 'ends_at' => $end, 'series_id' => $series->id,
                    ]));
                } catch (QueryException $e) {
                    if ($e->getCode() !== '23P01') {
                        throw $e;
                    }
                    $skipped[] = ['starts_at' => $start, 'reason' => 'instructor_busy'];

                    continue;
                }
                if ($remaining !== null) {
                    $remaining -= $durationMinutes;
                }
            }

            if ($created === []) {
                // Serija bez ijednog termina nema smisla; transakcija se ponistava, a izvjestaj ide pozivaocu.
                $series->delete();
            }
            $this->audit->record(new AuditEvent(
                action: 'lesson_series.created', resourceType: 'lesson_series', resourceId: $created === [] ? null : $series->id,
                context: ['enrollment_id' => $enrollment->id, 'created' => count($created), 'skipped' => count($skipped), 'weeks' => $weeks],
                actorUserId: $actor->id, actingOrganizationId: $organizationId,
            ));
            $this->audit->flush();

            return ['series' => $series, 'created' => $created, 'skipped' => $skipped, 'truncated' => $truncated];
        });
    }

    /** Otkazuje sve buduce termine serije koji su jos zakazani (ne i odrzane). @return int broj otkazanih */
    public function cancelFuture(LessonSeries $series, User $actor): int
    {
        if (! Gate::forUser($actor)->allows('create', Lesson::class)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($series, $actor): int {
            DB::selectOne('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['training-schedule:'.$series->organization_id]);
            $count = 0;
            $lessons = Lesson::query()->where('organization_id', $series->organization_id)->where('series_id', $series->id)
                ->whereIn('lesson_status', ['scheduled', 'pending_approval'])->where('starts_at', '>', now())->lockForUpdate()->get();
            foreach ($lessons as $lesson) {
                $lesson->forceFill(['lesson_status' => LessonStatus::Cancelled->value, 'cancelled_at' => now(), 'cancelled_by' => $actor->id, 'cancel_reason' => 'series'])->save();
                $this->waitlist->slotFreed($lesson);
                $count++;
            }
            $this->audit->record(new AuditEvent(
                action: 'lesson_series.cancelled', resourceType: 'lesson_series', resourceId: $series->id, context: ['cancelled' => $count],
                actorUserId: $actor->id, actingOrganizationId: $series->organization_id,
            ));
            $this->audit->flush();

            return $count;
        });
    }

    private function conflict(string $organizationId, Enrollment $enrollment, string $instructorId, string $vehicleId, CarbonImmutable $start, CarbonImmutable $end): ?string
    {
        $lessons = fn () => Lesson::query()->where('organization_id', $organizationId)->where('lesson_status', '!=', LessonStatus::Cancelled->value)
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start);

        if ($lessons()->where('instructor_id', $instructorId)->exists()
            || TheoryClass::query()->where('organization_id', $organizationId)->where('instructor_id', $instructorId)->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists()
            || Exam::query()->where('organization_id', $organizationId)->where('instructor_id', $instructorId)->where('exam_status', 'scheduled')
                ->where('scheduled_at', '<', $end)->where('scheduled_at', '>', $start->subHour())->exists()) {
            return 'instructor_busy';
        }
        if ($lessons()->where('vehicle_id', $vehicleId)->exists()) {
            return 'vehicle_busy';
        }
        if ($lessons()->whereHas('enrollment', fn ($q) => $q->where('organization_id', $organizationId)->where('student_id', $enrollment->student_id))->exists()) {
            return 'student_busy';
        }

        return null;
    }
}
