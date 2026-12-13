<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Learning\LearningCatalog;
use App\Domain\Learning\LearningRecommendations;
use App\Domain\Learning\LearningScope;
use App\Domain\Learning\LessonBlocks;
use App\Domain\Learning\LessonQuiz;
use App\Domain\Learning\ProgressTracker;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetUiLocale;
use App\Models\LearningAssignment;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\Student;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Ucenje (API za mobilnu aplikaciju, Sanctum ability student): kursevi, teme i napredak. Samo objavljen sadrzaj i samo vlastiti napredak;
 * jezik sadrzaja preko `?lang=` (zadano srpski, kao u portalu). Ugovor: contracts/integration-openapi.yaml.
 */
final class LearningController extends Controller
{
    public function __construct(private readonly LearningCatalog $catalog) {}

    public function courses(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $this->locale($request);

        return response()->json(['data' => array_map(fn (array $item): array => $this->courseSummary($item), $this->catalog->overview($student))]);
    }

    public function course(Request $request, string $course): JsonResponse
    {
        $student = $this->student($request);
        $this->locale($request);
        $model = $this->catalog->courses($student)->firstWhere('id', $course);
        abort_if($model === null, 404);
        $detail = $this->catalog->course($student, $model);

        return response()->json(['data' => $this->courseSummary(['course' => $model, 'total' => $detail['total'], 'done' => $detail['done'], 'percent' => $detail['percent'], 'next' => $detail['next']]) + [
            'chapters' => array_map(fn (array $chapter): array => [
                'id' => $chapter['chapter']?->id, 'title' => $chapter['chapter']?->localized('title'),
                'lessons' => array_map(fn (array $row): array => $this->lessonRow($row), $chapter['lessons']),
            ], $detail['chapters']),
        ]]);
    }

    public function lesson(Request $request, string $lesson, LessonQuiz $quiz, ProgressTracker $tracker): JsonResponse
    {
        $student = $this->student($request);
        $this->locale($request);
        $model = $this->lessonFor($student, $lesson);
        abort_unless($this->catalog->accessible($student, $model), 403);
        $progress = $tracker->opened($student, $model);
        $available = $quiz->available($model, $student->organization_id, $model->course->category);

        return response()->json(['data' => [
            'id' => $model->id, 'course_id' => $model->course_id, 'title' => $model->localized('title'), 'summary' => $model->localized('summary'),
            'version' => $model->version, 'estimated_minutes' => $model->estimated_minutes,
            'blocks' => LessonBlocks::forApi($model->localizedBlocks()),
            'question_areas' => $model->question_areas ?? [],
            'quiz' => ['available' => $available >= Cast::config('learning.quiz_min_questions', 3), 'pass_percent' => ProgressTracker::quizPassPercent()],
            'simulator_scenario' => config('learning.simulator_links') ? $model->simulator_scenario : null,
            'progress' => $this->progressRow($progress),
        ], 'meta' => ['disclaimer' => __('learning.disclaimer')]]);
    }

    public function progress(Request $request, LearningRecommendations $recommendations): JsonResponse
    {
        $student = $this->student($request);
        $this->locale($request);
        $resume = $this->catalog->resume($student);
        $assignments = LearningAssignment::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->with('lesson')->get()
            ->filter(fn (LearningAssignment $a): bool => $a->lesson !== null && $a->lesson->isPublished());

        return response()->json(['data' => [
            'courses' => array_map(fn (array $item): array => $this->courseSummary($item), $this->catalog->overview($student)),
            'resume_lesson_id' => $resume?->id,
            'recommended' => array_map(fn (array $r): array => ['lesson_id' => $r['lesson']->id, 'title' => $r['lesson']->localized('title'), 'reason' => $r['reason'], 'area' => $r['area'], 'percent' => $r['percent']], $recommendations->forStudent($student)),
            'assigned' => $assignments->map(fn (LearningAssignment $a): array => ['lesson_id' => $a->lesson_id, 'title' => $a->lesson?->localized('title'), 'due_on' => $a->due_on?->toDateString()])->values(),
        ]]);
    }

    public function record(Request $request, string $lesson, ProgressTracker $tracker): JsonResponse
    {
        $data = $request->validate(['event' => ['required', 'string', Rule::in(['opened', 'read'])]]);
        $student = $this->student($request);
        $model = $this->lessonFor($student, $lesson);
        abort_unless($this->catalog->accessible($student, $model), 403);
        $progress = $data['event'] === 'read' ? $tracker->markRead($student, $model) : $tracker->opened($student, $model);

        return response()->json(['data' => $this->progressRow($progress)]);
    }

    public function quiz(Request $request, string $lesson, LessonQuiz $quiz): JsonResponse
    {
        $student = $this->student($request);
        $model = $this->lessonFor($student, $lesson);
        abort_unless($this->catalog->accessible($student, $model), 403);
        $attempt = $quiz->start($student, $model);

        $questions = [];
        foreach ((array) $attempt->question_snapshot as $question) {
            $question = (array) $question;
            $options = [];
            foreach ((array) ($question['options'] ?? []) as $option) {
                $option = (array) $option;
                $options[] = ['id' => $option['id'] ?? null, 'option_text' => $option['text'] ?? null, 'sort_order' => $option['sort_order'] ?? null];
            }
            $questions[] = ['id' => $question['id'] ?? null, 'area' => $question['area'] ?? null, 'question_text' => $question['text'] ?? null, 'options' => $options];
        }

        return response()->json(['data' => ['attempt_id' => $attempt->id, 'questions' => $questions]], 201);
    }

    /**
     * @param  array{course: LearningCourse, total: int, done: int, percent: int, next: LearningLesson|null}  $item
     * @return array<string, mixed>
     */
    private function courseSummary(array $item): array
    {
        $course = $item['course'];

        return [
            'id' => $course->id, 'category' => $course->category, 'title' => $course->localized('title'), 'summary' => $course->localized('summary'),
            'source' => $course->organization_id === null ? 'platform' : 'school', 'lessons_total' => $item['total'], 'lessons_done' => $item['done'],
            'percent' => $item['percent'], 'next_lesson_id' => $item['next']?->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function lessonRow(array $row): array
    {
        /** @var LearningLesson $lesson */
        $lesson = $row['lesson'];

        return [
            'id' => $lesson->id, 'title' => $lesson->localized('title'), 'summary' => $lesson->localized('summary'), 'estimated_minutes' => $lesson->estimated_minutes,
            'version' => $lesson->version, 'state' => $row['state'], 'locked' => $row['locked'], 'required' => $row['assignment'] !== null,
            'quiz_available' => $row['quiz_available'], 'quiz_best_percent' => $row['quiz_best'], 'outdated' => $row['outdated'],
        ];
    }

    /** @return array<string, mixed> */
    private function progressRow(LearningProgress $progress): array
    {
        return [
            'state' => $progress->quiz_passed_at !== null ? LearningCatalog::QUIZ_PASSED : ($progress->read_at !== null ? LearningCatalog::READ : LearningCatalog::OPENED),
            'read_at' => $progress->read_at?->toIso8601String(), 'lesson_version' => $progress->lesson_version,
            'quiz_attempts' => $progress->quiz_attempts, 'quiz_best_percent' => $progress->quiz_best_percent, 'quiz_passed_at' => $progress->quiz_passed_at?->toIso8601String(),
        ];
    }

    private function lessonFor(Student $student, string $id): LearningLesson
    {
        $lesson = LearningScope::publishedLessons()->whereIn('course_id', $this->catalog->courses($student)->pluck('id'))->with('course')->find($id);
        abort_if($lesson === null, 404);

        return $lesson;
    }

    private function locale(Request $request): void
    {
        $lang = $request->query('lang');
        if (is_string($lang) && in_array($lang, SetUiLocale::SUPPORTED, true)) {
            app()->setLocale($lang);
        }
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()?->id)->firstOrFail();
    }
}
