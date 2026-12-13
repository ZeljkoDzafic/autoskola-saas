<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningCourse;
use App\Models\LearningLesson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** Sta polaznik smije vidjeti: samo objavljen sadrzaj (RLS dodatno pusta globalni paket samo u statusu published). */
final class LearningScope
{
    /** @return Builder<LearningCourse> */
    public static function publishedCourses(?string $category = null): Builder
    {
        return LearningCourse::query()->where('status', ContentStatus::Published->value)
            ->when($category !== null, fn (Builder $q) => $q->where('category', $category))
            ->orderBy('sort_order')->orderBy('title');
    }

    /** @return Builder<LearningLesson> */
    public static function publishedLessons(): Builder
    {
        return LearningLesson::query()->where('status', ContentStatus::Published->value)
            ->whereHas('course', fn (Builder $q) => $q->where('status', ContentStatus::Published->value))
            ->orderBy('sort_order')->orderBy('title');
    }

    /** Razmak izmedju oznake oblasti iz banke pitanja i oblasti teme: bez dijakritike, velikih slova i viska razmaka. */
    public static function areaKey(string $area): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', Str::ascii($area))));
    }
}
