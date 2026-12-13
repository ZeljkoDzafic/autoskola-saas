<?php

declare(strict_types=1);

namespace App\Domain\Skills;

use App\Models\Lesson;
use App\Models\LessonSkillRating;
use App\Models\Student;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Ocjena vjestina po terminu voznje (instruktor, nekoliko sekundi) i mapa napretka polaznika (najnovija ocjena po vjestini).
 * Lista vjestina je fiksna po kategoriji (config/training.php); ocjene su interna evidencija skole, ne sluzbena.
 */
final class SkillRatings
{
    public const int LEVEL_NOT_STARTED = 0;

    public const int LEVEL_LEARNING = 1;

    public const int LEVEL_INDEPENDENT = 2;

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return list<string> */
    public static function skillsFor(string $category): array
    {
        $skills = (array) config('training.skills');
        $list = $skills[$category] ?? $skills['default'] ?? [];

        return array_values(array_map(Cast::str(...), (array) $list));
    }

    /**
     * Upisuje ocjene za termin (ponovni upis istog termina mijenja ocjenu). Nepoznate vjestine se odbacuju; prazno ostaje neocijenjeno.
     *
     * @param  array<string, mixed>  $levels  vjestina => 0|1|2
     * @return int broj sacuvanih ocjena
     */
    public function rate(Lesson $lesson, array $levels, ?string $actorId): int
    {
        $lesson->loadMissing('enrollment');
        $allowed = self::skillsFor($lesson->enrollment->category);
        $saved = 0;
        foreach ($levels as $skill => $level) {
            if (! in_array($skill, $allowed, true) || $level === null || $level === '' || ! in_array(Cast::int($level), [0, 1, 2], true)) {
                continue;
            }
            LessonSkillRating::query()->updateOrCreate(
                ['lesson_id' => $lesson->id, 'skill' => $skill],
                ['organization_id' => $lesson->organization_id, 'student_id' => $lesson->enrollment->student_id, 'level' => Cast::int($level), 'rated_by' => $actorId, 'rated_at' => now()],
            );
            $saved++;
        }
        if ($saved > 0) {
            $this->audit->record(new AuditEvent(
                action: 'lesson.skills_rated', resourceType: 'lessons', resourceId: $lesson->id, context: ['count' => $saved],
                actorUserId: $actorId, actingOrganizationId: $lesson->organization_id,
            ));
            $this->audit->flush();
        }

        return $saved;
    }

    /** @return array<string, int> postojece ocjene termina (vjestina => nivo) */
    public function forLesson(Lesson $lesson): array
    {
        $out = [];
        foreach (LessonSkillRating::query()->where('organization_id', $lesson->organization_id)->where('lesson_id', $lesson->id)->get() as $rating) {
            $out[$rating->skill] = $rating->level;
        }

        return $out;
    }

    /**
     * Mapa napretka: za svaku vjestinu kategorije zadnja ocjena (null = nije ocijenjeno).
     *
     * @return list<array{skill: string, level: int|null}>
     */
    public function mapFor(Student $student, string $category): array
    {
        $latest = [];
        foreach (DB::table('lesson_skill_ratings')->where('organization_id', $student->organization_id)->where('student_id', $student->id)->orderBy('rated_at')->get(['skill', 'level']) as $row) {
            $latest[Cast::str($row->skill)] = Cast::int($row->level);
        }
        $map = [];
        foreach (self::skillsFor($category) as $skill) {
            $map[] = ['skill' => $skill, 'level' => $latest[$skill] ?? null];
        }

        return $map;
    }

    /**
     * Kategorije aktivnih upisa polaznika (za izbor liste vjestina).
     *
     * @return list<string>
     */
    public function categoriesOf(Student $student): array
    {
        $categories = [];
        foreach (DB::table('enrollments')->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->where('status', 'active')->distinct()->orderBy('category')->get(['category']) as $row) {
            $categories[] = Cast::str($row->category);
        }

        return $categories;
    }
}
