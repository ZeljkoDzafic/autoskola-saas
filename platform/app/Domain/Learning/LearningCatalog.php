<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningAssignment;
use App\Models\LearningChapter;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\Student;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pogled polaznika na kurseve: samo objavljen sadrzaj, kategorije iz njegovih aktivnih upisa, stanje svake teme
 * (nova, otvorena, procitana, kviz polozen, zakljucana preduslovom, obavezna) i napredak kursa. Poziva se u tenant kontekstu.
 *
 * @phpstan-type LessonRow array{lesson: LearningLesson, state: string, read: bool, done: bool, quiz_available: bool, quiz_best: int|null, assignment: LearningAssignment|null, locked: bool, blocked_by: list<LearningLesson>, outdated: bool, last_opened_at: CarbonImmutable|null}
 * @phpstan-type ChapterRows array{chapter: LearningChapter|null, lessons: list<LessonRow>}
 * @phpstan-type CourseDetail array{course: LearningCourse, total: int, done: int, read: int, percent: int, next: LearningLesson|null, chapters: list<ChapterRows>}
 */
final class LearningCatalog
{
    public const string NEW = 'new';

    public const string OPENED = 'opened';

    public const string READ = 'read';

    public const string QUIZ_PASSED = 'quiz_passed';

    public function __construct(private readonly LessonQuiz $quiz) {}

    /** @return list<string> kategorije aktivnih upisa polaznika */
    public function categories(Student $student): array
    {
        /** @var list<string> $categories */
        $categories = DB::table('enrollments')->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->where('status', 'active')->distinct()->pluck('category')->map(fn (mixed $c): string => Cast::str($c))->all();

        return $categories;
    }

    /** @return Collection<int, LearningCourse> */
    public function courses(Student $student): Collection
    {
        $categories = $this->categories($student);
        if ($categories === []) {
            return new Collection;
        }

        return LearningScope::publishedCourses()->whereIn('category', $categories)
            ->orderByRaw('organization_id IS NULL')->get();
    }

    /**
     * Pregled svih kurseva sa napretkom.
     *
     * @return list<array{course: LearningCourse, total: int, done: int, read: int, percent: int, next: LearningLesson|null}>
     */
    public function overview(Student $student): array
    {
        $out = [];
        foreach ($this->courses($student) as $course) {
            $detail = $this->course($student, $course);
            $out[] = ['course' => $course, 'total' => $detail['total'], 'done' => $detail['done'], 'read' => $detail['read'], 'percent' => $detail['percent'], 'next' => $detail['next']];
        }

        return $out;
    }

    /**
     * Kurs po poglavljima sa stanjem svake teme.
     *
     * @return CourseDetail
     */
    public function course(Student $student, LearningCourse $course): array
    {
        $lessons = LearningScope::publishedLessons()->where('course_id', $course->id)->with('chapter')->get();
        $progress = LearningProgress::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))->get()->keyBy('lesson_id');
        $assigned = LearningAssignment::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))->get()->keyBy('lesson_id');
        $counts = $this->quiz->areaCounts($student->organization_id, $course->category);

        /** @var array<string, LessonRow> $rows */
        $rows = [];
        foreach ($lessons as $lesson) {
            $p = $progress->get($lesson->id);
            $quizAvailable = $this->quiz->available($lesson, $student->organization_id, $course->category, $counts) >= max(1, Cast::config('learning.quiz_min_questions', 3));
            $state = $p === null ? self::NEW : ($p->quiz_passed_at !== null ? self::QUIZ_PASSED : ($p->read_at !== null ? self::READ : self::OPENED));
            $done = $state === self::QUIZ_PASSED || ($state === self::READ && ! $quizAvailable);
            $rows[$lesson->id] = [
                'lesson' => $lesson, 'state' => $state, 'read' => $p?->read_at !== null, 'done' => $done, 'quiz_available' => $quizAvailable,
                'quiz_best' => $p?->quiz_best_percent, 'assignment' => $assigned->get($lesson->id), 'locked' => false, 'blocked_by' => [],
                'outdated' => $p?->read_at !== null && $p->lesson_version < $lesson->version, 'last_opened_at' => $p?->last_opened_at,
            ];
        }
        // Preduslovi: tema je zakljucana dok sve objavljene preduslovne teme nisu procitane; obavezna tema se ne zakljucava (odluka skole).
        foreach ($rows as $id => $row) {
            $blocked = [];
            foreach ($row['lesson']->prerequisite_ids ?? [] as $prerequisite) {
                if (isset($rows[$prerequisite]) && ! $rows[$prerequisite]['read']) {
                    $blocked[] = $rows[$prerequisite]['lesson'];
                }
            }
            $rows[$id]['blocked_by'] = $blocked;
            $rows[$id]['locked'] = $blocked !== [] && $row['assignment'] === null;
        }

        /** @var array<string, ChapterRows> $chapters */
        $chapters = [];
        foreach ($course->chapters as $chapter) {
            $chapters[$chapter->id] = ['chapter' => $chapter, 'lessons' => []];
        }
        $chapters['none'] = ['chapter' => null, 'lessons' => []];
        foreach ($rows as $row) {
            $key = $row['lesson']->chapter_id !== null && isset($chapters[$row['lesson']->chapter_id]) ? $row['lesson']->chapter_id : 'none';
            $chapters[$key]['lessons'][] = $row;
        }
        /** @var list<ChapterRows> $chapters */
        $chapters = array_values(array_filter($chapters, fn (array $c): bool => $c['lessons'] !== []));

        $total = count($rows);
        $done = count(array_filter($rows, fn (array $r): bool => $r['done']));
        $read = count(array_filter($rows, fn (array $r): bool => $r['read']));
        $next = null;
        foreach ($chapters as $chapter) {
            foreach ($chapter['lessons'] as $row) {
                if (! $row['done'] && ! $row['locked']) {
                    $next = $row['lesson'];
                    break 2;
                }
            }
        }

        return ['course' => $course, 'total' => $total, 'done' => $done, 'read' => $read, 'percent' => $total === 0 ? 0 : (int) round($done / $total * 100), 'next' => $next, 'chapters' => $chapters];
    }

    /** Zadnja otvorena tema koja jos nije gotova ("nastavi gdje si stao"). */
    public function resume(Student $student): ?LearningLesson
    {
        $visible = $this->courses($student)->pluck('id');
        if ($visible->isEmpty()) {
            return null;
        }
        $rows = LearningProgress::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->whereNull('quiz_passed_at')->orderByDesc('last_opened_at')->limit(20)->get();
        foreach ($rows as $row) {
            $lesson = LearningScope::publishedLessons()->whereIn('course_id', $visible)->find($row->lesson_id);
            if ($lesson !== null && ($row->read_at === null || $lesson->version > $row->lesson_version)) {
                return $lesson;
            }
        }

        return null;
    }

    /** Tema je dostupna polazniku ako je objavljena, u njegovom kursu i nije zakljucana preduslovom (osim obavezne). */
    public function accessible(Student $student, LearningLesson $lesson): bool
    {
        $course = $this->courses($student)->firstWhere('id', $lesson->course_id);
        if ($course === null || ! $lesson->isPublished()) {
            return false;
        }
        foreach ($this->course($student, $course)['chapters'] as $chapter) {
            foreach ($chapter['lessons'] as $row) {
                if ($row['lesson']->id === $lesson->id) {
                    return $row['locked'] === false;
                }
            }
        }

        return false;
    }
}
