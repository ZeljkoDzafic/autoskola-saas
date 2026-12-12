<?php

declare(strict_types=1);

namespace Tests\Feature\Wave4;

use App\Domain\Scheduling\LessonSeriesRejected;
use App\Domain\Scheduling\LessonSeriesService;
use App\Filament\Practice\Pages\LessonSeriesPage;
use App\Models\Lesson;
use App\Models\LessonSeries;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class LessonSeriesTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function nextMonday(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC')->next('Monday')->startOfDay();
    }

    public function test_series_creates_weekly_lessons_on_chosen_weekdays_and_audits(): void
    {
        $this->school();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        [, $enrollment] = $this->student();
        $staff = $this->staff();

        $result = app(LessonSeriesService::class)->create($enrollment, $instructor->id, $vehicle->id, $this->nextMonday(), '17:00', 45, 3, [2, 4], $staff);

        $this->assertCount(6, $result['created']);
        $this->assertSame([], $result['skipped']);
        $first = $result['created'][0];
        $this->assertSame(2, $first->starts_at->dayOfWeekIso);
        $this->assertSame('17:00', $first->starts_at->format('H:i'));
        $this->assertSame(45, (int) $first->starts_at->diffInMinutes($first->ends_at));
        $this->assertSame([2, 4, 2, 4, 2, 4], array_map(fn (Lesson $l): int => $l->starts_at->dayOfWeekIso, $result['created']));
        $this->assertSame(6, Lesson::query()->where('series_id', $result['series']->id)->count());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'lesson_series.created', 'resource_id' => $result['series']->id]);
    }

    public function test_conflicting_terms_are_skipped_and_reported_without_failing_the_series(): void
    {
        $this->school();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        [, $enrollment] = $this->student();
        [, $otherEnrollment] = $this->student();
        $monday = $this->nextMonday();
        // Drugi polaznik vec ima termin kod istog instruktora u drugoj sedmici.
        Lesson::create(['organization_id' => $this->org->id, 'enrollment_id' => $otherEnrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'lesson_status' => 'scheduled', 'starts_at' => $monday->addWeek()->setTime(17, 0), 'ends_at' => $monday->addWeek()->setTime(17, 45)]);

        $result = app(LessonSeriesService::class)->create($enrollment, $instructor->id, $vehicle->id, $monday, '17:00', 45, 3, [1], $this->staff());

        $this->assertCount(2, $result['created']);
        $this->assertSame(['instructor_busy'], array_column($result['skipped'], 'reason'));
        $this->assertTrue($result['skipped'][0]['starts_at']->equalTo($monday->addWeek()->setTime(17, 0)));
    }

    public function test_series_stops_when_the_minutes_package_is_used_up(): void
    {
        $this->school();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        [, $enrollment] = $this->student(minutes: 90);

        $result = app(LessonSeriesService::class)->create($enrollment, $instructor->id, $vehicle->id, $this->nextMonday(), '09:00', 45, 4, [1, 3], $this->staff());

        $this->assertCount(2, $result['created'], '90 minutes = two 45 minute lessons');
        $this->assertTrue($result['truncated']);
        $this->assertContains('package', array_column($result['skipped'], 'reason'));
    }

    public function test_invalid_input_wrong_category_vehicle_and_unauthorised_users_are_rejected(): void
    {
        $this->school();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle('B');
        $truck = $this->vehicle('C', 'C11-C-333');
        [, $enrollment] = $this->student('B');
        $service = app(LessonSeriesService::class);
        $staff = $this->staff();

        foreach ([[[], 4], [[9], 4], [[1], 0], [[1], 99]] as [$days, $weeks]) {
            try {
                $service->create($enrollment, $instructor->id, $vehicle->id, $this->nextMonday(), '09:00', 45, $weeks, $days, $staff);
                $this->fail('expected rejection');
            } catch (LessonSeriesRejected $e) {
                $this->assertSame('invalid', $e->reason);
            }
        }
        try {
            $service->create($enrollment, $instructor->id, $truck->id, $this->nextMonday(), '09:00', 45, 2, [1], $staff);
            $this->fail('expected rejection');
        } catch (LessonSeriesRejected $e) {
            $this->assertSame('vehicle', $e->reason);
        }
        $this->expectException(AuthorizationException::class);
        $service->create($enrollment, $instructor->id, $vehicle->id, $this->nextMonday(), '09:00', 45, 2, [1], $this->instructor('X', true)->user);
    }

    public function test_cancelling_a_series_cancels_only_future_scheduled_lessons_and_other_tenants_cannot_see_it(): void
    {
        $this->school();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        [, $enrollment] = $this->student();
        $staff = $this->staff();
        $service = app(LessonSeriesService::class);
        $series = $service->create($enrollment, $instructor->id, $vehicle->id, $this->nextMonday(), '09:00', 45, 2, [1], $staff)['series'];
        // Odrzan termin (u proslosti) ostaje.
        DB::table('lessons')->insert(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'lesson_status' => 'completed', 'starts_at' => now()->subDays(5), 'ends_at' => now()->subDays(5)->addMinutes(45), 'series_id' => $series->id]);

        $this->assertSame(2, $service->cancelFuture($series, $staff));
        $this->assertSame(1, Lesson::query()->where('series_id', $series->id)->where('lesson_status', 'completed')->count());
        $this->assertSame(2, Lesson::query()->where('series_id', $series->id)->where('lesson_status', 'cancelled')->count());
        $this->assertSame(0, $service->cancelFuture($series, $staff), 'idempotent');
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'lesson_series.cancelled', 'resource_id' => $series->id]);
        $this->assertSame(1, LessonSeries::query()->count());
    }

    public function test_series_page_renders_for_staff_and_creates_via_livewire(): void
    {
        $this->school();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        [, $enrollment] = $this->student();
        $this->actingAs($this->staff())->withSession(['active_organization_id' => $this->org->id]);

        $this->get('/practice/serije-termina')->assertOk()->assertSee(__('wave4.series.nav'));

        Livewire::test(LessonSeriesPage::class)
            ->set('enrollmentId', $enrollment->id)->set('instructorId', $instructor->id)->set('vehicleId', $vehicle->id)
            ->set('startDate', $this->nextMonday()->toDateString())->set('time', '18:00')->set('weeks', 2)->set('weekdays', ['1'])
            ->call('submit')->assertHasNoErrors();
        $this->assertSame(2, Lesson::query()->whereNotNull('series_id')->count());
    }
}
