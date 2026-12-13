<?php

declare(strict_types=1);

namespace Tests\Feature\Instructor;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Authorization\InstructorScopeCache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class InstructorViewTest extends DatabaseTestCase
{
    use BuildsSchool;

    private Instructor $mine;

    private Instructor $other;

    private User $user;

    private Lesson $myLesson;

    private Lesson $otherLesson;

    private Enrollment $myEnrollment;

    private Enrollment $otherEnrollment;

    private string $myName;

    private string $otherName;

    private const string SCHOOL_TIMEZONE = 'Europe/Sarajevo';

    protected function setUp(): void
    {
        // Zona skole se postavlja prije podizanja aplikacije (kao u produkciji, APP_TIMEZONE=Europe/Sarajevo), pa test ne zavisi od okruzenja.
        foreach (['putenv' => null, '_ENV' => 'APP_TIMEZONE', '_SERVER' => 'APP_TIMEZONE'] as $kind => $key) {
            if ($kind === 'putenv') {
                putenv('APP_TIMEZONE='.self::SCHOOL_TIMEZONE);
            } else {
                $GLOBALS[$kind][$key] = self::SCHOOL_TIMEZONE;
            }
        }
        parent::setUp();
        $this->assertSame(self::SCHOOL_TIMEZONE, config('app.timezone'));
        // Fiksno podne po vremenu skole: test ne smije zavisiti od doba dana ni od razlike UTC / Europe/Sarajevo oko ponoci.
        Carbon::setTestNow(Carbon::now('Europe/Sarajevo')->setTime(12, 0));
        $this->school();
        $this->mine = $this->instructor('Moj Instruktor', true);
        $this->other = $this->instructor('Drugi Instruktor', true);
        $this->user = $this->mine->user;
        $vehicle = $this->vehicle();
        $vehicle2 = $this->vehicle('B', 'B22-B-222');
        [, $this->myEnrollment] = $this->student();
        [, $this->otherEnrollment] = $this->student();
        $base = ['organization_id' => $this->org->id, 'lesson_status' => 'scheduled'];
        $this->myLesson = Lesson::create($base + ['enrollment_id' => $this->myEnrollment->id, 'instructor_id' => $this->mine->id, 'vehicle_id' => $vehicle->id,
            'starts_at' => now()->subHours(2), 'ends_at' => now()->subHour()]);
        $this->otherLesson = Lesson::create($base + ['enrollment_id' => $this->otherEnrollment->id, 'instructor_id' => $this->other->id, 'vehicle_id' => $vehicle2->id,
            'starts_at' => now()->subHours(2), 'ends_at' => now()->subHour()]);
        $this->myName = $this->myEnrollment->student->full_name;
        $this->otherName = $this->otherEnrollment->student->full_name;
        app(InstructorScopeCache::class)->flush();
    }

    public function test_instructor_sees_only_own_rows_through_every_scoped_model(): void
    {
        $this->actingAs($this->user);
        $theoryOther = TheoryClass::create(['organization_id' => $this->org->id, 'instructor_id' => $this->other->id, 'location_id' => $this->location->id,
            'title' => 'Tuđe', 'category' => 'B', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'capacity' => 5]);
        Exam::create(['organization_id' => $this->org->id, 'enrollment_id' => $this->otherEnrollment->id, 'student_id' => $this->otherEnrollment->student_id,
            'exam_type' => 'practical', 'exam_status' => 'scheduled', 'instructor_id' => $this->other->id, 'scheduled_at' => now()->addDay()]);

        $this->assertSame([$this->myLesson->id], Lesson::query()->pluck('id')->all());
        $this->assertSame(0, TheoryClass::query()->count());
        $this->assertSame(0, Exam::query()->count());
        $this->assertSame([$this->myEnrollment->student_id], Student::query()->pluck('id')->all(), 'only candidates with my lessons');
        $this->assertSame([$this->myEnrollment->id], Enrollment::query()->pluck('id')->all());
        $this->assertNotNull($theoryOther->id);
    }

    public function test_admin_is_not_restricted(): void
    {
        $this->actingAs($this->staff());
        app(InstructorScopeCache::class)->flush();

        $this->assertSame(2, Lesson::query()->count());
    }

    public function test_policies_deny_other_instructors_lessons_and_any_schedule_edit_from_the_panel(): void
    {
        $this->actingAs($this->user);

        $this->assertTrue(Gate::allows('view', $this->myLesson));
        $this->assertFalse(Gate::allows('view', Lesson::withoutGlobalScopes()->findOrFail($this->otherLesson->id)));
        $this->assertTrue(Gate::allows('record', $this->myLesson));
        $this->assertFalse(Gate::allows('record', Lesson::withoutGlobalScopes()->findOrFail($this->otherLesson->id)));
        $this->assertFalse(Gate::allows('update', $this->myLesson), 'schedule is changed by staff, not by instructors');
        $this->assertFalse(Gate::allows('create', Lesson::class));
        $this->assertFalse(Gate::allows('delete', $this->myLesson));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
        putenv('APP_TIMEZONE=UTC');
        $_ENV['APP_TIMEZONE'] = $_SERVER['APP_TIMEZONE'] = 'UTC';
    }

    public function test_my_day_page_computes_today_in_the_school_timezone_not_utc(): void
    {
        // 00:30 po vremenu skole je jos prethodni dan po UTC: "danas" je dan skole, pa se termin u 00:45 lokalno prikazuje bez ?date.
        $today = Carbon::now('Europe/Sarajevo')->startOfDay();
        Carbon::setTestNow($today->copy()->setTime(0, 30));
        $this->assertNotSame($today->toDateString(), Carbon::now('UTC')->toDateString(), 'pretpostavka testa: UTC datum je drugaciji');
        $vehicle = $this->vehicle('B', 'B33-B-333');
        [, $enrollment] = $this->student();
        Lesson::create(['organization_id' => $this->org->id, 'lesson_status' => 'scheduled', 'enrollment_id' => $enrollment->id, 'instructor_id' => $this->mine->id,
            'vehicle_id' => $vehicle->id, 'starts_at' => $today->copy()->setTime(0, 45), 'ends_at' => $today->copy()->setTime(1, 45)]);
        $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);

        $page = $this->get('/instruktor')->assertOk();
        $page->assertSee($enrollment->student->full_name)->assertSee($today->format('d.m.Y.'));
        $this->assertStringContainsString('00:45', $page->getContent());
    }

    public function test_my_day_page_lists_only_my_lessons(): void
    {
        $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);

        $response = $this->get('/instruktor')->assertOk();
        $response->assertSee($this->myName);
        $response->assertDontSee($this->otherName);
        $response->assertSee('instructor-manifest.webmanifest', false);
    }

    public function test_instructor_records_a_held_lesson_with_attendance_notes_and_km(): void
    {
        $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);

        $this->post('/instruktor/termin/'.$this->myLesson->id, [
            'attendance_status' => 'present', 'training_unit' => 'Parkiranje', 'km_start' => 100, 'km_end' => 112, 'notes' => 'Dobro',
        ])->assertRedirect();

        $lesson = Lesson::query()->findOrFail($this->myLesson->id);
        $this->assertSame('completed', $lesson->lesson_status->value);
        $this->assertSame('present', $lesson->attendance_status);
        $this->assertSame(['Parkiranje', 100, 112], [$lesson->training_unit, $lesson->km_start, $lesson->km_end]);
        $this->assertSame($this->user->id, $lesson->attendance_recorded_by);

        $this->post('/instruktor/termin/'.$this->myLesson->id, ['attendance_status' => 'present', 'km_start' => 50, 'km_end' => 10])->assertSessionHasErrors('km_end');
    }

    public function test_instructor_cannot_record_someone_elses_lesson_or_class(): void
    {
        $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);
        $class = TheoryClass::create(['organization_id' => $this->org->id, 'instructor_id' => $this->other->id, 'location_id' => $this->location->id,
            'title' => 'Tuđe', 'category' => 'B', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'capacity' => 5]);

        $this->post('/instruktor/termin/'.$this->otherLesson->id, ['attendance_status' => 'present'])->assertNotFound();
        $this->post('/instruktor/predavanje/'.$class->id, ['attendance' => ['x' => 'present']])->assertNotFound();
        $this->assertSame('scheduled', Lesson::withoutGlobalScopes()->findOrFail($this->otherLesson->id)->lesson_status->value);
    }

    public function test_instructor_records_theory_attendance_for_own_class(): void
    {
        $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);
        $class = TheoryClass::create(['organization_id' => $this->org->id, 'instructor_id' => $this->mine->id, 'location_id' => $this->location->id,
            'title' => 'Moje', 'category' => 'B', 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2), 'capacity' => 5]);
        $attendee = TheoryClassAttendee::create(['organization_id' => $this->org->id, 'theory_class_id' => $class->id, 'student_id' => $this->myEnrollment->student_id]);

        $this->post('/instruktor/predavanje/'.$class->id, ['attendance' => [$attendee->id => 'absent']])->assertRedirect();

        $this->assertSame('absent', $attendee->fresh()->attendance_status);
    }

    public function test_instructor_register_download_is_limited_to_own_diary(): void
    {
        $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);
        $query = ['from' => '2027-01-01', 'to' => '2027-12-31'];

        $this->get('/practice/evidencije/instruktor.csv?'.http_build_query($query + ['instructor_id' => $this->mine->id]))->assertOk();
        $this->get('/practice/evidencije/instruktor.csv?'.http_build_query($query + ['instructor_id' => $this->other->id]))->assertForbidden();
    }

    public function test_user_without_instructor_record_gets_no_my_day(): void
    {
        $this->actingAs($this->staff())->withSession(['active_organization_id' => $this->org->id]);

        $this->get('/instruktor')->assertForbidden();
        $this->assertNotNull(Vehicle::query()->first());
    }
}
