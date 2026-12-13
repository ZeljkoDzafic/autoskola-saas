<?php

declare(strict_types=1);

namespace Tests\Feature\Learning;

use App\Models\LearningLesson;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsLearning;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class LearningApiTest extends DatabaseTestCase
{
    use BuildsLearning, BuildsSchool;

    public function test_student_api_flow_and_isolation(): void
    {
        $org = $this->school();
        [$student, , $user] = $this->student();
        $course = $this->publishedCourse($org, 'api', 'B', 2);
        $lessons = LearningLesson::query()->where('course_id', $course->id)->orderBy('sort_order')->get();
        DB::table('learning_lessons')->where('id', $lessons[0]->id)->update(['blocks' => json_encode([['type' => 'text', 'data' => ['body' => 'Tekst']], ['type' => 'verify', 'data' => ['note' => '[PROVJERA] interno']], ['type' => 'sign', 'data' => ['key' => 'priority.stop']]])]);
        $this->questionsIn($org, 'Saobracajni znakovi', 5);
        $this->selectOrganization($org->id);
        $token = $user->createToken('t', ['student'])->plainTextToken;

        $this->getJson('/public/student/learning/courses')->assertUnauthorized();

        $list = $this->withToken($token)->getJson('/public/student/learning/courses')->assertOk()->assertJsonPath('data.0.id', $course->id)->assertJsonPath('data.0.lessons_total', 2)->assertJsonPath('data.0.source', 'school');
        $this->assertSame($lessons[0]->id, $list->json('data.0.next_lesson_id'));
        $this->withToken($token)->getJson('/public/student/learning/courses/'.$course->id)->assertOk()->assertJsonPath('data.chapters.0.lessons.0.state', 'new');

        $detail = $this->withToken($token)->getJson('/public/student/learning/lessons/'.$lessons[0]->id)->assertOk()->assertJsonPath('data.quiz.available', true)->assertJsonPath('data.progress.state', 'opened');
        $types = array_column($detail->json('data.blocks'), 'type');
        $this->assertSame(['text', 'sign'], $types, 'blok za provjeru se ne salje');
        $this->assertStringStartsWith('<svg', $detail->json('data.blocks.1.data.svg'));

        $this->withToken($token)->postJson('/public/student/learning/lessons/'.$lessons[0]->id.'/progress', ['event' => 'nesto'])->assertUnprocessable();
        $this->withToken($token)->postJson('/public/student/learning/lessons/'.$lessons[0]->id.'/progress', ['event' => 'read'])->assertOk()->assertJsonPath('data.state', 'read');
        $this->withToken($token)->postJson('/public/student/learning/lessons/'.$lessons[0]->id.'/quiz')->assertCreated()->assertJsonCount(5, 'data.questions');
        $this->withToken($token)->getJson('/public/student/learning/progress')->assertOk()->assertJsonStructure(['data' => ['courses', 'resume_lesson_id', 'recommended', 'assigned']]);

        // tudji sadrzaj i nepoznata tema
        $other = $this->publishedCourse(Organization::factory()->create(), 'tudji');
        $this->selectOrganization($org->id);
        $this->withToken($token)->getJson('/public/student/learning/courses/'.$other->id)->assertNotFound();
        $this->withToken($token)->getJson('/public/student/learning/lessons/'.fake()->uuid())->assertNotFound();

        // drugi polaznik ne vidi tudji napredak
        [, , $secondUser] = $this->student();
        $second = $secondUser->createToken('t', ['student'])->plainTextToken;
        $this->selectOrganization($org->id);
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/public/student/learning/courses/'.$course->id)->assertOk()->assertJsonPath('data.chapters.0.lessons.0.state', 'new');
        $this->assertSame(1, DB::table('learning_progress')->count());
    }

    public function test_lang_parameter_selects_translation_with_serbian_fallback(): void
    {
        $org = $this->school();
        [, , $user] = $this->student();
        $course = $this->publishedCourse($org, 'jezik', 'B', 1);
        $course->update(['translations' => ['en' => ['title' => 'Theory B']]]);
        $this->selectOrganization($org->id);
        $token = $user->createToken('t', ['student'])->plainTextToken;
        $this->withToken($token)->getJson('/public/student/learning/courses?lang=en')->assertJsonPath('data.0.title', 'Theory B');
        $this->withToken($token)->getJson('/public/student/learning/courses?lang=hr')->assertJsonPath('data.0.title', 'Kurs jezik');
    }
}
