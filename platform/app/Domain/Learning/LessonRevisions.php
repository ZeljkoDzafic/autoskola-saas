<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningLesson;
use App\Models\LearningLessonRevision;
use App\Support\Cast;

/**
 * Verzije teme: svaka izmjena sadrzaja (naslov, sazetak, blokovi, oblasti) podize verziju, upisuje snimak i vraca temu na nacrt,
 * pa izmijenjen tekst ne ostaje objavljen bez novog strucnog pregleda. Izmjene rasporeda, preduslova i prijevoda ne dizu verziju.
 */
final class LessonRevisions
{
    public static function register(): void
    {
        LearningLesson::created(fn (LearningLesson $lesson) => self::snapshot($lesson));
        LearningLesson::updating(function (LearningLesson $lesson): void {
            if (! $lesson->isDirty(LearningLesson::CONTENT_FIELDS) || $lesson->isDirty('version')) {
                return;
            }
            $lesson->version = Cast::int($lesson->getOriginal('version')) + 1;
            if ($lesson->isClean('status') && in_array($lesson->status, ['reviewed', 'published'], true)) {
                $lesson->status = ContentStatus::Draft->value;
                $lesson->reviewed_by = null;
                $lesson->reviewed_at = null;
                $lesson->published_at = null;
            }
        });
        LearningLesson::updated(function (LearningLesson $lesson): void {
            if ($lesson->wasChanged('version')) {
                self::snapshot($lesson);
            }
        });
    }

    private static function snapshot(LearningLesson $lesson): void
    {
        LearningLessonRevision::query()->updateOrCreate(
            ['lesson_id' => $lesson->id, 'version' => $lesson->version],
            ['organization_id' => $lesson->organization_id, 'title' => $lesson->title, 'blocks' => $lesson->blocks ?? [], 'status' => $lesson->status, 'changed_by' => auth()->id()],
        );
    }
}
