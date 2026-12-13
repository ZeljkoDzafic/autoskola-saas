<?php

declare(strict_types=1);

namespace Tests\Feature\Wave4;

use App\Domain\Directory\SchoolDirectory;
use App\Domain\Leaderboard\Leaderboard;
use App\Domain\Leaderboard\LeaderboardRejected;
use App\Domain\Skills\SkillRatings;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class SkillsLeaderboardDirectoryTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    public function test_instructor_rates_skills_on_a_held_lesson_and_student_and_guardian_see_the_map(): void
    {
        $this->school();
        $instructor = $this->instructor('Ins', true);
        $vehicle = $this->vehicle();
        [$student, $enrollment, $user] = $this->student();
        $lesson = Lesson::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'lesson_status' => 'scheduled', 'starts_at' => now()->subHours(2), 'ends_at' => now()->subHour()]);

        $this->actingAs($instructor->user)->withSession(['active_organization_id' => $this->org->id]);
        $this->post('/instruktor/termin/'.$lesson->id, ['attendance_status' => 'present', 'skills' => ['roundabout' => '1', 'parking_parallel' => '2', 'bogus' => '2', 'reversing' => '']])->assertRedirect();
        $this->post('/instruktor/termin/'.$lesson->id, ['attendance_status' => 'present', 'skills' => ['roundabout' => '2']])->assertRedirect();
        $this->post('/instruktor/termin/'.$lesson->id, ['attendance_status' => 'present', 'skills' => ['roundabout' => '7']])->assertSessionHasErrors('skills.roundabout');

        $map = collect(app(SkillRatings::class)->mapFor($student, 'B'))->keyBy('skill');
        $this->assertSame(2, $map['roundabout']['level'], 're-rating replaces the level');
        $this->assertSame(2, $map['parking_parallel']['level']);
        $this->assertNull($map['reversing']['level']);
        $this->assertSame(2, DB::table('lesson_skill_ratings')->count(), 'unknown skill and blank value are discarded');
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'lesson.skills_rated', 'resource_id' => $lesson->id]);

        $this->actingAs($user)->get('/student/vjestine')->assertOk()->assertSee(__('wave4.skills.names.roundabout'));
        $this->actingAs($user)->getJson('/student/vjestine')->assertOk();
    }

    private function answers(string $studentId, int $correct, string $finished, string $area = 'Znakovi'): void
    {
        $bank = QuestionBank::query()->firstOrCreate(['organization_id' => $this->org->id, 'name' => 'B'], ['category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'S']);
        $q = Question::create(['organization_id' => $this->org->id, 'question_bank_id' => $bank->id, 'category' => 'B', 'area' => $area, 'question_text' => 'P'.uniqid(), 'correct_answer' => 'T']);
        $attempt = TestAttempt::create(['organization_id' => $this->org->id, 'student_id' => $studentId, 'question_bank_id' => $bank->id, 'status' => 'completed', 'mode' => 'practice', 'score' => $correct, 'max_score' => $correct, 'started_at' => $finished, 'finished_at' => $finished]);
        foreach (range(1, $correct) as $_) {
            TestAnswer::create(['organization_id' => $this->org->id, 'test_attempt_id' => $attempt->id, 'question_id' => $q->id, 'option_id' => null, 'is_correct' => true]);
        }
    }

    public function test_leaderboard_needs_opt_in_enough_participants_hides_names_and_excludes_minors(): void
    {
        $this->school();
        config(['training.leaderboard.min_participants' => 3, 'training.leaderboard.daily_cap' => 5]);
        $board = app(Leaderboard::class);
        $now = CarbonImmutable::parse('2027-03-10 12:00:00', 'UTC'); // srijeda
        $students = [];
        foreach (range(1, 3) as $i) {
            [$s] = $this->student();
            $students[] = $s;
            $board->join($s);
        }
        $this->answers($students[0]->id, 9, '2027-03-09 10:00:00'); // plafon 5 po danu
        $this->answers($students[1]->id, 3, '2027-03-08 10:00:00');
        $this->answers($students[2]->id, 50, '2027-03-01 10:00:00'); // prosla sedmica

        $view = $board->weekly($students[1], $now);
        $this->assertTrue($view['shown']);
        $this->assertSame([5, 3, 0], array_column($view['top'], 'points'));
        $this->assertSame(2, $view['me']['rank']);
        $names = json_encode($view, JSON_THROW_ON_ERROR);
        foreach ($students as $s) {
            $this->assertStringNotContainsString($s->last_name, $names);
        }

        $outsider = $this->student()[0];
        $this->assertFalse($board->weekly($outsider, $now)['shown'], 'not joined = no list');

        $board->leave($students[2]);
        $this->assertFalse($board->weekly($students[0], $now)['shown'], 'below the minimum the list is hidden');
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'leaderboard.left']);

        $minor = $this->student()[0];
        $minor->forceFill(['date_of_birth' => now()->subYears(15)])->save();
        try {
            $board->join($minor->fresh());
            $this->fail('minor accepted');
        } catch (LeaderboardRejected $e) {
            $this->assertSame('not_eligible', $e->reason);
        }
        config(['training.leaderboard.allow_minors' => true]);
        $this->assertSame($minor->id, $board->join($minor->fresh())->student_id);
    }

    public function test_streak_and_badges_are_personal(): void
    {
        $this->school();
        config(['training.badges.min_answers' => 4, 'training.badges.min_percent' => 80]);
        [$student] = $this->student();
        $board = app(Leaderboard::class);
        $now = CarbonImmutable::parse('2027-03-10 12:00:00', 'UTC');
        $this->answers($student->id, 2, '2027-03-10 08:00:00');
        $this->answers($student->id, 2, '2027-03-09 08:00:00');
        $this->answers($student->id, 2, '2027-03-08 08:00:00');
        $this->answers($student->id, 2, '2027-03-05 08:00:00');

        $this->assertSame(3, $board->streak($student, $now));
        $this->assertSame(3, $board->streak($student, $now->subHours(8)->setTime(1, 0)), 'streak is alive until the day ends');
        $this->assertSame(0, $board->streak($student, $now->addDays(3)));
        $this->assertSame([['area' => 'Znakovi', 'percent' => 100]], $board->badges($student));
    }

    public function test_leaderboard_page_join_and_leave_flow(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id]);

        $this->get('/student/rang-lista')->assertOk()->assertSee(__('wave4.leaderboard.join'));
        $this->post('/student/rang-lista/ucestvuj')->assertRedirect(route('student.leaderboard'));
        $pseudonym = DB::table('leaderboard_participants')->value('pseudonym');
        $this->get('/student/rang-lista')->assertOk()->assertSee($pseudonym)->assertDontSee($student->last_name);
        $this->post('/student/rang-lista/izlaz')->assertRedirect();
        $this->assertSame(0, DB::table('leaderboard_participants')->count());
        $this->getJson('/student/rang-lista')->assertOk();
    }

    public function test_directory_computes_distance_without_a_provider_and_sorts_by_it(): void
    {
        $near = Organization::factory()->create(['city' => 'Sarajevo', 'status' => 'active', 'public_name' => 'Blizu']);
        $far = Organization::factory()->create(['city' => 'Mostar', 'status' => 'active', 'public_name' => 'Daleko']);
        $none = Organization::factory()->create(['city' => 'Tuzla', 'status' => 'active', 'public_name' => 'Bez koordinata']);
        DB::table('organizations')->where('id', $near->id)->update(['latitude' => 43.85643, 'longitude' => 18.41342]);
        DB::table('organizations')->where('id', $far->id)->update(['latitude' => 43.34333, 'longitude' => 17.80806]);

        $list = app(SchoolDirectory::class)->search(sort: 'distance', nearLat: 43.86, nearLng: 18.42);

        $this->assertSame(['Blizu', 'Daleko', 'Bez koordinata'], $list->pluck('public_name')->all());
        $this->assertLessThan(2.0, $list[0]->distance_km);
        $this->assertEqualsWithDelta(75.7, $list[1]->distance_km, 1.0);
        $this->assertNull($list[2]->distance_km);
        $this->assertSame(0.0, SchoolDirectory::distanceKm(43.0, 18.0, 43.0, 18.0));

        $this->get('/skole?sort=distance&near_lat=43.86&near_lng=18.42')->assertOk()->assertSee('openstreetmap.org', false);
        $this->getJson('/public/schools?sort=distance&near_lat=43.86&near_lng=18.42')->assertOk()->assertJsonPath('data.0.public_name', 'Blizu');
        $this->getJson('/public/schools?near_lat=200&near_lng=18')->assertStatus(422);
        $this->getJson('/public/schools?sort=distance')->assertOk()->assertJsonPath('meta.sort', 'rating');
        $this->assertNotNull($none->id);
    }

    public function test_new_tables_are_tenant_isolated_under_rls_and_fail_closed(): void
    {
        $this->school();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        [$student, $enrollment] = $this->student();
        $lesson = Lesson::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'lesson_status' => 'scheduled', 'starts_at' => now()->subHours(2), 'ends_at' => now()->subHour()]);
        $series = DB::table('lesson_series')->insertGetId(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'first_starts_at' => now(), 'duration_minutes' => 45, 'weeks' => 1, 'weekdays' => '{1}'], 'id');
        DB::table('lesson_skill_ratings')->insert(['organization_id' => $this->org->id, 'lesson_id' => $lesson->id, 'student_id' => $student->id, 'skill' => 'roundabout', 'level' => 1]);
        DB::table('leaderboard_participants')->insert(['organization_id' => $this->org->id, 'student_id' => $student->id, 'pseudonym' => 'Brzi Znak 42']);
        DB::table('instructor_risk_notices')->insert(['organization_id' => $this->org->id, 'instructor_id' => $instructor->id, 'student_id' => $student->id, 'reason' => 'inactive']);
        $mine = $this->org;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            $tables = ['lesson_series', 'lesson_skill_ratings', 'leaderboard_participants', 'instructor_risk_notices'];
            $out = [];
            foreach (['', $other->id, $mine->id] as $tenant) {
                DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $tenant]);
                $out[] = array_map(fn (string $t): int => DB::table($t)->count(), $tables);
            }

            return $out;
        });

        $this->assertSame([[0, 0, 0, 0], [0, 0, 0, 0], [1, 1, 1, 1]], $counts);
        $this->assertNotNull($series);
    }
}
