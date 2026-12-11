<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Student;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Statistika napretka polaznika u probnim testovima: prosjek, najbolji rezultat, trend zadnjih 10 pokusaja,
 * tacnost po oblasti i broj pitanja koja se jos griješe. Svi upiti nose organization_id i student_id.
 */
final class ProgressStats
{
    public const int TREND = 10;

    /**
     * @return array{attempts: int, average: ?int, best: ?int, exams: int, exams_passed: int, trend: list<int>, areas: list<array{area: string, answered: int, correct: int, percent: int}>, open_mistakes: int}
     */
    public function forStudent(Student $student): array
    {
        $done = DB::table('test_attempts')->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->where('status', 'completed')->where('max_score', '>', 0)->orderByDesc('finished_at')
            ->get(['score', 'max_score', 'mode', 'passed']);
        $percents = $done->map(fn (object $a): int => (int) round(Cast::int($a->score) / max(1, Cast::int($a->max_score)) * 100));
        $exams = $done->where('mode', 'exam');

        /** @var list<array{area: string, answered: int, correct: int, percent: int}> $areas */
        $areas = DB::table('test_answers')
            ->join('test_attempts', 'test_attempts.id', '=', 'test_answers.test_attempt_id')
            ->join('questions', 'questions.id', '=', 'test_answers.question_id')
            ->where('test_answers.organization_id', $student->organization_id)->where('test_attempts.organization_id', $student->organization_id)
            ->where('questions.organization_id', $student->organization_id)->where('test_attempts.student_id', $student->id)
            ->groupBy('questions.area')->orderBy('questions.area')
            ->selectRaw('questions.area as area, count(*) as answered, sum(case when test_answers.is_correct then 1 else 0 end) as correct')->get()
            ->map(fn (object $r): array => [
                'area' => Cast::str($r->area), 'answered' => Cast::int($r->answered), 'correct' => Cast::int($r->correct),
                'percent' => (int) round(Cast::int($r->correct) / max(1, Cast::int($r->answered)) * 100),
            ])->sortBy('percent')->values()->all();

        $open = DB::table('test_answers')->join('test_attempts', 'test_attempts.id', '=', 'test_answers.test_attempt_id')
            ->join('questions', 'questions.id', '=', 'test_answers.question_id')
            ->where('test_answers.organization_id', $student->organization_id)->where('test_attempts.organization_id', $student->organization_id)
            ->where('questions.organization_id', $student->organization_id)->where('questions.is_published', true)
            ->where('test_attempts.student_id', $student->id)->where('test_answers.is_correct', false)
            ->distinct()->count('test_answers.question_id');

        return [
            'attempts' => $done->count(),
            'average' => $percents->isEmpty() ? null : (int) round(Cast::int($percents->avg())),
            'best' => $percents->isEmpty() ? null : Cast::int($percents->max()),
            'exams' => $exams->count(),
            'exams_passed' => $exams->where('passed', true)->count(),
            'trend' => array_values(array_map(Cast::int(...), $percents->take(self::TREND)->reverse()->values()->all())),
            'areas' => $areas,
            'open_mistakes' => $open,
        ];
    }
}
