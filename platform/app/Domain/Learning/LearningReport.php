<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningAssignment;
use App\Models\LearningCourse;
use App\Models\LearningProgress;
use App\Models\Student;
use Carbon\CarbonImmutable;

/**
 * Izvjestaj skole: napredak kursa po polazniku (procitano, kviz polozen, zadnja aktivnost) i obavezne teme (dodijeljeno, gotovo, probijen rok).
 * Obuhvata polaznike sa aktivnim upisom u kategoriji kursa; pravilo "gotovo" je isto kao u portalu polaznika (LearningCatalog).
 * Poziva se u tenant kontekstu skole; instruktor sa ogranicenim pogledom vidi samo svoje polaznike (scope modela Student).
 */
final class LearningReport
{
    public function __construct(private readonly LessonQuiz $quiz) {}

    /**
     * @return list<array{student: Student, course: LearningCourse, total: int, read: int, quiz_passed: int, done: int, percent: int, last_activity: CarbonImmutable|null, assigned: int, assigned_done: int, overdue: int}>
     */
    public function rows(string $organizationId, ?string $courseId = null): array
    {
        $courses = LearningScope::publishedCourses()->when($courseId !== null, fn ($q) => $q->where('id', $courseId))->get();
        $out = [];
        foreach ($courses as $course) {
            $lessons = LearningScope::publishedLessons()->where('course_id', $course->id)->get();
            if ($lessons->isEmpty()) {
                continue;
            }
            $counts = $this->quiz->areaCounts($organizationId, $course->category);
            $quizReady = [];
            foreach ($lessons as $lesson) {
                $quizReady[$lesson->id] = $this->quiz->available($lesson, $organizationId, $course->category, $counts) >= max(1, (int) config('learning.quiz_min_questions', 3));
            }
            $students = Student::query()->where('organization_id', $organizationId)
                ->whereHas('enrollments', fn ($q) => $q->where('organization_id', $organizationId)->where('status', 'active')->where('category', $course->category))
                ->orderBy('last_name')->orderBy('first_name')->get();
            $progress = LearningProgress::query()->where('organization_id', $organizationId)->whereIn('lesson_id', $lessons->pluck('id'))
                ->whereIn('student_id', $students->pluck('id'))->get()->groupBy('student_id');
            $assignments = LearningAssignment::query()->where('organization_id', $organizationId)->whereIn('lesson_id', $lessons->pluck('id'))
                ->whereIn('student_id', $students->pluck('id'))->get()->groupBy('student_id');

            foreach ($students as $student) {
                $byLesson = ($progress->get($student->id) ?? collect())->keyBy('lesson_id');
                $isDone = fn (string $lessonId): bool => ($row = $byLesson->get($lessonId)) !== null
                    && ($row->quiz_passed_at !== null || ($row->read_at !== null && ! ($quizReady[$lessonId] ?? false)));
                $done = $lessons->filter(fn ($l): bool => $isDone($l->id))->count();
                $mine = $assignments->get($student->id) ?? collect();
                $out[] = [
                    'student' => $student, 'course' => $course, 'total' => $lessons->count(),
                    'read' => $byLesson->filter(fn ($r): bool => $r->read_at !== null)->count(),
                    'quiz_passed' => $byLesson->filter(fn ($r): bool => $r->quiz_passed_at !== null)->count(),
                    'done' => $done, 'percent' => (int) round($done / $lessons->count() * 100),
                    'last_activity' => $byLesson->max('last_opened_at'),
                    'assigned' => $mine->count(), 'assigned_done' => $mine->filter(fn ($a): bool => $isDone($a->lesson_id))->count(),
                    'overdue' => $mine->filter(fn ($a): bool => $a->due_on !== null && $a->due_on->isPast() && ! $a->due_on->isToday() && ! $isDone($a->lesson_id))->count(),
                ];
            }
        }

        return $out;
    }

    /** @return list<list<string|int>> redovi za CSV (zaglavlje + podaci) */
    public function csvRows(string $organizationId, ?string $courseId = null): array
    {
        $lines = [[__('learning.report.student'), __('learning.report.course'), __('learning.report.total'), __('learning.report.read'), __('learning.report.quiz_passed'), __('learning.report.percent'), __('learning.report.last_activity'), __('learning.report.assigned'), __('learning.report.assigned_done'), __('learning.report.overdue')]];
        foreach ($this->rows($organizationId, $courseId) as $row) {
            $lines[] = [
                $row['student']->full_name, $row['course']->title, $row['total'], $row['read'], $row['quiz_passed'], $row['percent'],
                $row['last_activity']?->format('d.m.Y.') ?? '', $row['assigned'], $row['assigned_done'], $row['overdue'],
            ];
        }

        return $lines;
    }
}
