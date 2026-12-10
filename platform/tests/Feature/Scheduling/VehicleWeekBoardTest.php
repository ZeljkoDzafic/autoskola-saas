<?php

declare(strict_types=1);

namespace Tests\Feature\Scheduling;

use App\Domain\Scheduling\VehicleWeekBoard;
use App\Models\Lesson;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class VehicleWeekBoardTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function lesson(string $vehicleId, CarbonImmutable $at, string $status = 'scheduled'): Lesson
    {
        static $enrollmentId = null;
        [, $enrollment] = $this->student();
        $instructor = $this->instructor('I'.random_int(1, 99999));

        return Lesson::create([
            'organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicleId,
            'starts_at' => $at, 'ends_at' => $at->addHour(), 'lesson_status' => $status,
        ]);
    }

    public function test_board_groups_lessons_per_vehicle_and_day_within_the_week_only(): void
    {
        $this->school();
        $a = $this->vehicle('B', 'A11-A-111');
        $b = $this->vehicle('B', 'B22-B-222');
        $monday = CarbonImmutable::parse('2027-03-01 00:00', 'UTC');
        $this->lesson($a->id, $monday->setTime(9, 0));
        $this->lesson($a->id, $monday->addDays(2)->setTime(10, 0), 'cancelled');
        $this->lesson($b->id, $monday->addDays(6)->setTime(8, 0));
        $this->lesson($b->id, $monday->addDays(7)->setTime(8, 0));
        $this->lesson($b->id, $monday->subDay()->setTime(8, 0));

        $board = VehicleWeekBoard::build($this->org->id, $monday->addDays(3), 'UTC');

        $this->assertSame('2027-03-01', $board['start']->toDateString());
        $this->assertCount(2, $board['rows']);
        $byPlate = collect($board['rows'])->keyBy(fn (array $r): string => $r['vehicle']->license_plate);
        $this->assertSame(1, $byPlate['A11-A-111']['days']['2027-03-01']->count());
        $this->assertSame(['cancelled'], $byPlate['A11-A-111']['days']['2027-03-03']->map(fn (Lesson $l): string => $l->lesson_status->value)->all());
        $this->assertSame(1, $byPlate['B22-B-222']['days']['2027-03-07']->count());
        $this->assertSame(1, collect($byPlate['B22-B-222']['days'])->sum(fn ($d): int => $d->count()));
        $this->assertFalse($board['truncated']);
    }

    public function test_board_never_shows_other_schools_lessons_or_vehicles(): void
    {
        $this->school();
        $mine = $this->vehicle('B', 'A11-A-111');
        $monday = CarbonImmutable::parse('2027-03-01 00:00', 'UTC');
        $this->lesson($mine->id, $monday->setTime(9, 0));
        $firstOrg = $this->org;

        $this->school();
        $theirs = $this->vehicle('B', 'Z99-Z-999');
        $this->lesson($theirs->id, $monday->setTime(9, 0));
        $this->selectOrganization($this->org->id);
        $board = VehicleWeekBoard::build($this->org->id, $monday, 'UTC');

        $this->assertSame(['Z99-Z-999'], collect($board['rows'])->map(fn (array $r): ?string => $r['vehicle']?->license_plate)->all());
        $this->assertNotSame($firstOrg->id, $this->org->id);
        $this->assertInstanceOf(Organization::class, $firstOrg);
    }

    public function test_pages_render_for_staff_with_audit_and_navigation(): void
    {
        $this->school();
        $vehicle = $this->vehicle();
        $this->lesson($vehicle->id, CarbonImmutable::now()->startOfWeek()->addHours(30));
        $staff = $this->staff('admin');

        $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id])->get('/practice/sedmica-vozila')
            ->assertOk()->assertSee($vehicle->license_plate)->assertSee(__('scheduling.vehicle_week'));
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'schedule.vehicle_week_viewed']);
        $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id])->get('/practice/pretplata')
            ->assertOk()->assertSee(__('plans.title'));
    }
}
