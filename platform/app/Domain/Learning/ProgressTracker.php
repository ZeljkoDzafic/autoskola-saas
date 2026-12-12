<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Support\Cast;
use Carbon\CarbonImmutable;

/**
 * Zapis napretka polaznika po temi: otvorena, procitana (potvrda polaznika) i kviz (najbolji rezultat, polozeno od praga iz config/learning.php).
 * Sve se pise unutar tenant konteksta i samo za vlastitog polaznika.
 */
final class ProgressTracker
{
    public static function quizPassPercent(): int
    {
        return max(1, min(100, Cast::config('learning.quiz_pass_percent', 80)));
    }

    /** Otvaranje teme: prvi put pocinje napredak; zadnje otvaranje pokrece "nastavi gdje si stao". */
    public function opened(Student $student, LearningLesson $lesson, ?CarbonImmutable $now = null): LearningProgress
    {
        $now ??= CarbonImmutable::now();
        $row = $this->row($student, $lesson);
        $row->last_opened_at = $now;
        $row->save();

        return $row;
    }

    /** "Procitao sam": biljezi verziju teme koja je procitana. */
    public function markRead(Student $student, LearningLesson $lesson, ?CarbonImmutable $now = null): LearningProgress
    {
        $now ??= CarbonImmutable::now();
        $row = $this->row($student, $lesson);
        $row->fill(['read_at' => $now, 'lesson_version' => $lesson->version, 'last_opened_at' => $now])->save();

        return $row;
    }

    /** Poziva se pri predaji testa; odnosi se samo na pokusaje pokrenute iz teme (learning_lesson_id). */
    public function recordQuiz(TestAttempt $attempt): void
    {
        if ($attempt->learning_lesson_id === null || $attempt->status !== 'completed' || (int) $attempt->max_score <= 0) {
            return;
        }
        $lesson = LearningLesson::query()->find($attempt->learning_lesson_id);
        $student = Student::query()->where('organization_id', $attempt->organization_id)->find($attempt->student_id);
        if ($lesson === null || $student === null) {
            return;
        }
        $percent = (int) round(Cast::int($attempt->score) / max(1, Cast::int($attempt->max_score)) * 100);
        $row = $this->row($student, $lesson);
        $row->quiz_attempts++;
        $row->quiz_best_percent = max($row->quiz_best_percent ?? 0, $percent);
        if ($percent >= self::quizPassPercent() && $row->quiz_passed_at === null) {
            $row->quiz_passed_at = CarbonImmutable::now();
        }
        $row->save();
    }

    private function row(Student $student, LearningLesson $lesson): LearningProgress
    {
        return LearningProgress::query()->firstOrCreate(
            ['organization_id' => $student->organization_id, 'student_id' => $student->id, 'lesson_id' => $lesson->id],
            ['lesson_version' => $lesson->version, 'started_at' => now(), 'last_opened_at' => now()],
        );
    }
}
