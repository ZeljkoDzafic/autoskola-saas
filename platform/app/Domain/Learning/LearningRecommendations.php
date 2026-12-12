<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Domain\Training\ProgressStats;
use App\Models\LearningLesson;
use App\Models\Student;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Preporuke "ponovi temu": oblasti u kojima je polaznik slab u probnim testovima (postojeca statistika) ili ima pitanja kojima je dosao rok
 * razmaknutog ponavljanja, povezane sa objavljenim temama koje te oblasti navode. Transparentno: svaka preporuka nosi razlog; nema automatskih odluka.
 */
final class LearningRecommendations
{
    public function __construct(private readonly ProgressStats $stats, private readonly LearningCatalog $catalog) {}

    /**
     * @return list<array{lesson: LearningLesson, reason: string, area: string, percent: int|null}>
     */
    public function forStudent(Student $student): array
    {
        $visible = $this->catalog->courses($student)->pluck('id');
        if ($visible->isEmpty()) {
            return [];
        }
        $weakPercent = Cast::config('learning.recommend.weak_percent', 70);
        $minAnswers = Cast::config('learning.recommend.min_answers', 5);
        /** @var list<array{area: string, percent: int|null, reason: string}> $signals */
        $signals = [];
        foreach ($this->stats->forStudent($student)['areas'] as $row) {
            if ($row['answered'] >= $minAnswers && $row['percent'] < $weakPercent) {
                $signals[] = ['area' => $row['area'], 'percent' => $row['percent'], 'reason' => 'weak_area'];
            }
        }
        $due = DB::table('student_question_state')->join('questions', 'questions.id', '=', 'student_question_state.question_id')
            ->where('student_question_state.organization_id', $student->organization_id)->where('questions.organization_id', $student->organization_id)
            ->where('student_question_state.student_id', $student->id)->where('questions.is_published', true)
            ->where('student_question_state.due_on', '<=', now()->toDateString())->distinct()->pluck('questions.area');
        foreach ($due as $area) {
            $signals[] = ['area' => Cast::str($area), 'percent' => null, 'reason' => 'due_review'];
        }

        $lessons = LearningScope::publishedLessons()->whereIn('course_id', $visible)->get();
        $out = [];
        foreach ($signals as $signal) {
            $key = LearningScope::areaKey($signal['area']);
            foreach ($lessons as $lesson) {
                $keys = array_map(fn (mixed $a): string => LearningScope::areaKey(Cast::str($a)), $lesson->question_areas ?? []);
                if (in_array($key, $keys, true) && ! isset($out[$lesson->id])) {
                    $out[$lesson->id] = ['lesson' => $lesson, 'reason' => $signal['reason'], 'area' => $signal['area'], 'percent' => $signal['percent']];
                }
            }
        }

        return array_slice(array_values($out), 0, max(1, Cast::config('learning.recommend.limit', 5)));
    }
}
