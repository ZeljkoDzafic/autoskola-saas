<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Learning\LearningCatalog;
use App\Domain\Learning\LearningRecommendations;
use App\Domain\Learning\LearningScope;
use App\Domain\Learning\LessonQuiz;
use App\Domain\Learning\ProgressTracker;
use App\Domain\Training\PracticeTest;
use App\Models\LearningAssignment;
use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Portal polaznika: kursevi, teme, "procitao sam" i kratki kviz teme. Polaznik vidi samo objavljen sadrzaj i samo svoj napredak. */
final class Learning
{
    public function __construct(private readonly LearningCatalog $catalog) {}

    public function index(Request $request, LearningRecommendations $recommendations): View
    {
        $student = $this->student($request);
        $overview = $this->catalog->overview($student);
        $assignments = LearningAssignment::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->with('lesson')->orderByRaw('due_on IS NULL')->orderBy('due_on')->get()
            ->filter(fn (LearningAssignment $a): bool => $a->lesson !== null && $a->lesson->isPublished());
        $doneIds = LearningProgress::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->whereNotNull('read_at')->pluck('lesson_id')->all();

        return view('student.learning.index', [
            'overview' => $overview, 'resume' => $this->catalog->resume($student), 'recommendations' => $recommendations->forStudent($student),
            'assignments' => $assignments->reject(fn (LearningAssignment $a): bool => in_array($a->lesson_id, $doneIds, true))->values(),
            'hasEnrollment' => $this->catalog->categories($student) !== [],
        ]);
    }

    public function course(Request $request, string $course): View
    {
        $student = $this->student($request);
        $model = $this->catalog->courses($student)->firstWhere('id', $course);
        abort_if($model === null, 404);

        return view('student.learning.course', ['detail' => $this->catalog->course($student, $model)]);
    }

    public function lesson(Request $request, string $lesson, ProgressTracker $tracker, LessonQuiz $quiz, PracticeTest $tests): View|RedirectResponse
    {
        $student = $this->student($request);
        $model = $this->lessonFor($student, $lesson);
        $detail = $this->catalog->course($student, $model->course);
        $siblings = [];
        foreach ($detail['chapters'] as $chapter) {
            foreach ($chapter['lessons'] as $sibling) {
                $siblings[] = $sibling;
            }
        }
        $position = null;
        foreach ($siblings as $index => $sibling) {
            if ($sibling['lesson']->id === $model->id) {
                $position = $index;
                break;
            }
        }
        abort_if($position === null, 404);
        $row = $siblings[$position];
        if ($row['locked']) {
            return to_route('student.learning.course', ['course' => $model->course_id], 303)->with('learning_locked', $model->id);
        }
        $progress = $tracker->opened($student, $model);

        return view('student.learning.lesson', [
            'lesson' => $model, 'course' => $model->course, 'progress' => $progress, 'row' => $row,
            'previous' => $position > 0 ? $siblings[$position - 1]['lesson'] : null,
            'next' => $siblings[$position + 1]['lesson'] ?? null,
            'quizCount' => $quiz->available($model, $student->organization_id, $model->course->category),
            'practice' => $this->practiceOptions($student, $model, $tests),
            'simulatorLink' => $this->simulatorLink($model),
        ]);
    }

    public function read(Request $request, string $lesson, ProgressTracker $tracker): RedirectResponse
    {
        $student = $this->student($request);
        $model = $this->lessonFor($student, $lesson);
        abort_unless($this->catalog->accessible($student, $model), 403);
        $tracker->markRead($student, $model);

        return to_route('student.learning.lesson', ['lesson' => $model->id], 303)->with('learning_read', true);
    }

    public function quiz(Request $request, string $lesson, LessonQuiz $quiz): RedirectResponse
    {
        $student = $this->student($request);
        $model = $this->lessonFor($student, $lesson);
        abort_unless($this->catalog->accessible($student, $model), 403);
        $attempt = $quiz->start($student, $model);

        return to_route('student.tests.show', ['attempt' => $attempt->id], 303);
    }

    private function lessonFor(Student $student, string $id): LearningLesson
    {
        $visible = $this->catalog->courses($student)->pluck('id');
        $lesson = LearningScope::publishedLessons()->whereIn('course_id', $visible)->with('course')->find($id);
        abort_if($lesson === null, 404);

        return $lesson;
    }

    /**
     * Vjezba pitanja iz iste oblasti: parovi (banka, oblast banke) cije se oblasti poklapaju sa oblastima teme (bez dijakritike).
     *
     * @return list<array{bank: string, area: string, bank_name: string}>
     */
    private function practiceOptions(Student $student, LearningLesson $lesson, PracticeTest $tests): array
    {
        $keys = array_map(fn (mixed $a): string => LearningScope::areaKey((string) $a), $lesson->question_areas ?? []);
        if ($keys === []) {
            return [];
        }
        $out = [];
        $banks = QuestionBank::query()->where('organization_id', $student->organization_id)->where('is_active', true)->where('category', $lesson->course->category)->orderBy('name')->get();
        foreach ($banks as $bank) {
            foreach ($tests->areas($bank) as $area) {
                if (in_array(LearningScope::areaKey($area), $keys, true)) {
                    $out[] = ['bank' => $bank->id, 'area' => $area, 'bank_name' => $bank->name];
                }
            }
        }

        return $out;
    }

    /** Placeholder veza sa scenarijem u web simulatoru: samo kad je zastavica ukljucena i URL podesen; scenarij se ne izmislja. */
    private function simulatorLink(LearningLesson $lesson): ?string
    {
        $base = config('learning.simulator_url');
        if (! config('learning.simulator_links') || $lesson->simulator_scenario === null || ! is_string($base) || $base === '') {
            return null;
        }

        return rtrim($base, '/').'?scenario='.rawurlencode($lesson->simulator_scenario);
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()?->id)->firstOrFail();
    }
}
