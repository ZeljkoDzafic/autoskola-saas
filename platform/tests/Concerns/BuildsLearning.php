<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Domain\Learning\ContentStatus;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\Organization;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait BuildsLearning
{
    /** Objavljen kurs sa jednom temom (direktno u bazi, bez toka odobravanja) za skolu ili globalno (null). */
    protected function publishedCourse(?Organization $org, string $slug = 'kurs-b', string $category = 'B', int $lessons = 2): LearningCourse
    {
        $reviewer = User::factory()->create();
        $make = function () use ($org, $slug, $category, $lessons, $reviewer): LearningCourse {
            $course = LearningCourse::withoutGlobalScopes()->create([
                'organization_id' => $org?->id, 'slug' => $slug, 'category' => $category, 'title' => 'Kurs '.$slug, 'summary' => 'Sažetak',
                'status' => ContentStatus::Published->value, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'published_at' => now(),
            ]);
            for ($i = 1; $i <= $lessons; $i++) {
                LearningLesson::withoutGlobalScopes()->create([
                    'organization_id' => $org?->id, 'course_id' => $course->id, 'slug' => $slug.'-t'.$i, 'title' => 'Tema '.$i.' '.$slug, 'summary' => 'Sažetak teme',
                    'sort_order' => $i * 10, 'estimated_minutes' => 5, 'question_areas' => ['Saobraćajni znakovi'],
                    'blocks' => [['type' => 'text', 'data' => ['body' => 'Tekst teme '.$i]], ['type' => 'remember', 'data' => ['body' => 'Zapamti']]],
                    'status' => ContentStatus::Published->value, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'published_at' => now(),
                ]);
            }

            return $course;
        };

        if ($org === null) {
            DB::transaction(function () use ($make, &$course): void {
                DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");
                $course = $make();
            });
            // u testu je vanjska transakcija, pa bi lokalna oznaka platforme ostala do kraja testa
            DB::selectOne("select set_config('autoskola.platform_operations', '', true)");

            return $course;
        }
        $this->selectOrganization($org->id);

        return $make();
    }

    /** Banka sa $count pitanja u oblasti (svako sa dvije opcije, jedna tacna). */
    protected function questionsIn(Organization $org, string $area = 'Saobraćajni znakovi', int $count = 5, string $category = 'B'): QuestionBank
    {
        $this->selectOrganization($org->id);
        $bank = QuestionBank::create(['organization_id' => $org->id, 'name' => 'Banka '.$category, 'category' => $category, 'is_active' => true]);
        for ($i = 1; $i <= $count; $i++) {
            $question = Question::create([
                'organization_id' => $org->id, 'question_bank_id' => $bank->id, 'category' => $category, 'area' => $area,
                'question_text' => 'Pitanje '.$i, 'correct_answer' => 'Tačno', 'is_published' => true,
            ]);
            QuestionOption::create(['organization_id' => $org->id, 'question_id' => $question->id, 'option_text' => 'Tačno', 'is_correct' => true, 'sort_order' => 0]);
            QuestionOption::create(['organization_id' => $org->id, 'question_id' => $question->id, 'option_text' => 'Netačno', 'is_correct' => false, 'sort_order' => 1]);
        }

        return $bank;
    }
}
