<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Domain\Training\PracticeTest;
use App\Models\LearningLesson;
use App\Models\Question;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Support\Cast;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kratki kviz na kraju teme: pitanja iz banke skole u oblastima koje je tema navela (question_areas). Kviz je obican probni test u rezimu
 * vjezbe (bez vremena, provjera po pitanju), pa ulazi u statistiku, slabe oblasti i razmaknuto ponavljanje; predaja azurira napredak teme.
 * Ako skola nema dovoljno upotrebljivih pitanja u tim oblastima, kviz nije dostupan (tema se i dalje moze procitati).
 */
final class LessonQuiz
{
    public function __construct(private readonly PracticeTest $tests) {}

    /**
     * Broj upotrebljivih pitanja po oblasti (kljuc oblasti bez dijakritike) u aktivnim bankama skole za kategoriju.
     *
     * @return array<string, int>
     */
    public function areaCounts(string $organizationId, string $category): array
    {
        $rows = DB::table('questions')->join('question_banks', 'question_banks.id', '=', 'questions.question_bank_id')
            ->where('questions.organization_id', $organizationId)->where('question_banks.organization_id', $organizationId)
            ->where('question_banks.is_active', true)->where('questions.is_published', true)->where('questions.category', $category)
            ->whereRaw('(select count(*) from question_options o where o.question_id = questions.id and o.organization_id = questions.organization_id) >= 2')
            ->whereRaw('exists (select 1 from question_options o where o.question_id = questions.id and o.organization_id = questions.organization_id and o.is_correct)')
            ->groupBy('questions.area')->selectRaw('questions.area as area, count(*) as total')->get();
        $counts = [];
        foreach ($rows as $row) {
            $key = LearningScope::areaKey(Cast::str($row->area));
            $counts[$key] = ($counts[$key] ?? 0) + Cast::int($row->total);
        }

        return $counts;
    }

    /** @param  array<string, int>|null  $counts  vec izracunate oblasti (da se ne ponavlja upit po temi) */
    public function available(LearningLesson $lesson, string $organizationId, ?string $category = null, ?array $counts = null): int
    {
        $keys = $this->areaKeys($lesson);
        if ($keys === []) {
            return 0;
        }
        $counts ??= $this->areaCounts($organizationId, $category ?? $lesson->course->category);

        return array_sum(array_map(fn (string $key): int => $counts[$key] ?? 0, $keys));
    }

    /** @return list<string> */
    public function areaKeys(LearningLesson $lesson): array
    {
        return array_values(array_unique(array_map(fn (mixed $area): string => LearningScope::areaKey(Cast::str($area)), $lesson->question_areas ?? [])));
    }

    public function start(Student $student, LearningLesson $lesson): TestAttempt
    {
        $questions = $this->pick($student, $lesson);
        if ($questions->count() < max(1, Cast::config('learning.quiz_min_questions', 3))) {
            throw ValidationException::withMessages(['quiz' => __('learning.quiz.unavailable')]);
        }
        $snapshot = $questions->map(fn (Question $question): array => $this->tests->snapshotRow($question, $question->questionBank))->values()->all();
        $first = $questions->first();

        return TestAttempt::create([
            'organization_id' => $student->organization_id, 'student_id' => $student->id, 'question_bank_id' => $first?->question_bank_id,
            'status' => 'in_progress', 'started_at' => now(), 'question_snapshot' => $snapshot, 'mode' => 'practice',
            'learning_lesson_id' => $lesson->id,
        ]);
    }

    /** @return Collection<int, Question> */
    private function pick(Student $student, LearningLesson $lesson): Collection
    {
        $keys = $this->areaKeys($lesson);
        if ($keys === []) {
            return new Collection;
        }
        $category = $lesson->course->category;
        $areas = DB::table('questions')->where('organization_id', $student->organization_id)->where('category', $category)->distinct()->pluck('area')
            ->map(fn (mixed $area): string => Cast::str($area))->filter(fn (string $area): bool => in_array(LearningScope::areaKey($area), $keys, true))->values()->all();
        if ($areas === []) {
            return new Collection;
        }

        return Question::query()->where('questions.organization_id', $student->organization_id)->where('category', $category)->where('is_published', true)
            ->whereIn('area', $areas)
            ->whereHas('questionBank', fn ($q) => $q->where('organization_id', $student->organization_id)->where('is_active', true))
            ->with(['questionBank', 'options' => fn ($q) => $q->where('organization_id', $student->organization_id)->orderBy('sort_order')->orderBy('id')])
            ->inRandomOrder()->limit(60)->get()
            ->filter(fn (Question $question): bool => $this->tests->eligible($question, $question->questionBank))
            ->take(max(1, Cast::config('learning.quiz_questions', 5)))->values();
    }
}
