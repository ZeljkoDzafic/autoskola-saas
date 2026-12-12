<?php

declare(strict_types=1);

namespace Tests\Feature\Requirements;

use App\Domain\Requirements\ExamRequirements;
use App\Models\ExamRequirementSetting;
use App\Models\Organization;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class ExamRequirementsTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private function lesson(string $enrollmentId, int $minutes, string $status = 'completed', string $attendance = 'present'): void
    {
        $i = $this->instructor('I'.random_int(1, 99999));
        $v = $this->vehicle('B', 'P-'.random_int(1000, 9999));
        DB::table('lessons')->insert([
            'organization_id' => $this->org->id, 'enrollment_id' => $enrollmentId, 'instructor_id' => $i->id, 'vehicle_id' => $v->id, 'lesson_status' => $status,
            'attendance_status' => $attendance, 'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addMinutes($minutes),
        ]);
    }

    public function test_without_school_settings_nothing_is_required_or_claimed(): void
    {
        $this->school();
        [, $enrollment] = $this->student();

        $r = app(ExamRequirements::class)->forEnrollment($enrollment);

        $this->assertSame([false, false, []], [$r['configured'], $r['ready'], $r['conditions']]);
    }

    public function test_conditions_use_school_thresholds_and_ignore_absences(): void
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        ExamRequirementSetting::create(['organization_id' => $this->org->id, 'category' => 'B', 'min_driving_minutes' => 90, 'min_theory_hours' => 2, 'require_signoff' => true]);
        $this->lesson($enrollment->id, 60);
        $this->lesson($enrollment->id, 45, 'no_show', 'absent');
        $class = TheoryClass::create(['organization_id' => $this->org->id, 'instructor_id' => $this->instructor()->id, 'location_id' => $this->location->id, 'title' => 'Z', 'category' => 'B',
            'starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(3)->addMinutes(90), 'capacity' => 10]);
        TheoryClassAttendee::create(['organization_id' => $this->org->id, 'theory_class_id' => $class->id, 'student_id' => $student->id, 'attended' => true]);

        $svc = app(ExamRequirements::class);
        $r = $svc->forEnrollment($enrollment->fresh());
        $byKey = array_column($r['conditions'], null, 'key');
        $this->assertSame([60, 90, false], [$byKey['driving_minutes']['current'], $byKey['driving_minutes']['required'], $byKey['driving_minutes']['met']]);
        $this->assertSame([1.5, false], [$byKey['theory_hours']['current'], $byKey['theory_hours']['met']]);
        $this->assertFalse($r['ready']);

        $this->lesson($enrollment->id, 40);
        TheoryClassAttendee::query()->where('student_id', $student->id)->update(['attended' => true]);
        $class->update(['ends_at' => now()->subDays(3)->addMinutes(150)]);
        $this->assertFalse($svc->forEnrollment($enrollment->fresh())['ready'], 'sign-off still missing');

        $svc->signOff($enrollment, $this->staff('admin')->id);
        $this->assertTrue($svc->forEnrollment($enrollment->fresh())['ready']);
        $this->assertSame(1, DB::table('access_audit_logs')->where('action', 'enrollment.requirements_signed_off')->count());

        $svc->signOff($enrollment, $this->staff('admin')->id, false);
        $this->assertFalse($svc->forEnrollment($enrollment->fresh())['ready']);
    }

    public function test_settings_table_is_isolated_under_rls_and_unique_per_category(): void
    {
        $this->school();
        ExamRequirementSetting::create(['organization_id' => $this->org->id, 'category' => 'B', 'min_driving_minutes' => 10]);
        $mine = $this->org;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            $none = DB::table('exam_requirement_settings')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('exam_requirement_settings')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine->id]);

            return [$none, $foreign, DB::table('exam_requirement_settings')->count()];
        });
        $this->assertSame([0, 0, 1], $counts);

        $this->expectException(QueryException::class);
        ExamRequirementSetting::create(['organization_id' => $this->org->id, 'category' => 'B']);
    }

    public function test_board_resource_and_portal_pages_render_with_the_disclaimer(): void
    {
        $this->school();
        [, $enrollment, $user] = $this->student();
        ExamRequirementSetting::create(['organization_id' => $this->org->id, 'category' => 'B', 'min_driving_minutes' => 30]);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->withSession(['active_organization_id' => $this->org->id])->get('/practice/spremnost-za-ispit')
            ->assertOk()->assertSee(__('smart.requirements.disclaimer'), false);
        $this->actingAs($admin)->withSession(['active_organization_id' => $this->org->id])->get('/practice/uslovi-za-ispit')->assertOk();
        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])->get('/student')
            ->assertOk()->assertSee(__('smart.requirements.portal_title'));
        $this->assertNotNull($enrollment);
    }
}
