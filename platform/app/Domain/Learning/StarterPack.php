<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningChapter;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Ucitavanje pocetnog paketa platforme (organization_id NULL) iz database/seeders/data/learning/*.php. Sve teme ulaze kao nacrt u statusu
 * "ceka strucni pregled"; paket se NIKAD ne objavljuje automatski. Ponovno pokretanje je idempotentno: nove teme se dodaju, teme u nacrtu/na
 * cekanju se osvjezavaju (nova verzija), a vec odobrene ili objavljene se ne diraju. Pise kao platforma (autoskola.platform_operations) unutar transakcije.
 *
 * @phpstan-type Stats array{courses: int, chapters: int, lessons_created: int, lessons_updated: int, lessons_kept: int}
 */
final class StarterPack
{
    /** @return Stats */
    public function install(?string $file = null): array
    {
        $files = $file !== null ? [$file] : (glob(config()->string('learning.starter_pack_path').'/*.php') ?: []);
        /** @var Stats $stats */
        $stats = ['courses' => 0, 'chapters' => 0, 'lessons_created' => 0, 'lessons_updated' => 0, 'lessons_kept' => 0];

        foreach ($files as $path) {
            /** @var array{course: array<string, mixed>, chapters: list<array<string, mixed>>, lessons: list<array<string, mixed>>} $pack */
            $pack = require $path;
            DB::transaction(function () use ($pack, &$stats): void {
                DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");
                $this->installPack($pack, $stats);
            });
        }

        return $stats;
    }

    /**
     * @param  array{course: array<string, mixed>, chapters: list<array<string, mixed>>, lessons: list<array<string, mixed>>}  $pack
     * @param  Stats  $stats
     */
    private function installPack(array $pack, array &$stats): void
    {
        $meta = $pack['course'];
        $course = LearningCourse::withoutGlobalScopes()->whereNull('organization_id')->where('slug', Cast::str($meta['slug']))->first();
        $attributes = [
            'category' => Cast::str($meta['category']), 'title' => Cast::str($meta['title']), 'summary' => Cast::str($meta['summary'] ?? ''),
            'sort_order' => Cast::int($meta['sort_order'] ?? 0), 'translations' => $meta['translations'] ?? [],
        ];
        if ($course === null) {
            $course = LearningCourse::create(['organization_id' => null, 'slug' => Cast::str($meta['slug']), 'status' => ContentStatus::AwaitingReview->value] + $attributes);
            $stats['courses']++;
        } elseif (in_array($course->status, [ContentStatus::Draft->value, ContentStatus::AwaitingReview->value], true)) {
            $course->update($attributes);
        }

        $chapterIds = [];
        foreach ($pack['chapters'] as $index => $chapter) {
            $row = LearningChapter::withoutGlobalScopes()->whereNull('organization_id')->where('course_id', $course->id)->where('slug', Cast::str($chapter['slug']))->first();
            $values = ['title' => Cast::str($chapter['title']), 'summary' => Cast::str($chapter['summary'] ?? ''), 'sort_order' => ($index + 1) * 10, 'translations' => $chapter['translations'] ?? []];
            if ($row === null) {
                $row = LearningChapter::create(['organization_id' => null, 'course_id' => $course->id, 'slug' => Cast::str($chapter['slug'])] + $values);
                $stats['chapters']++;
            } else {
                $row->update($values);
            }
            $chapterIds[Cast::str($chapter['slug'])] = $row->id;
        }

        /** @var array<string, string> $lessonIds */
        $lessonIds = [];
        foreach ($pack['lessons'] as $lesson) {
            $slug = Cast::str($lesson['slug']);
            $existing = LearningLesson::withoutGlobalScopes()->whereNull('organization_id')->where('course_id', $course->id)->where('slug', $slug)->first();
            $content = [
                'title' => Cast::str($lesson['title']), 'summary' => Cast::str($lesson['summary'] ?? ''),
                'blocks' => $lesson['blocks'], 'question_areas' => $lesson['areas'] ?? [],
            ];
            $structure = [
                'chapter_id' => $chapterIds[Cast::str($lesson['chapter'] ?? '')] ?? null, 'sort_order' => Cast::int($lesson['sort_order'] ?? 0),
                'estimated_minutes' => Cast::int($lesson['minutes'] ?? 0) ?: null, 'simulator_scenario' => $lesson['simulator'] ?? null,
                'translations' => $lesson['translations'] ?? [],
            ];
            if ($existing === null) {
                $existing = LearningLesson::create(['organization_id' => null, 'course_id' => $course->id, 'slug' => $slug, 'status' => ContentStatus::AwaitingReview->value] + $content + $structure);
                $stats['lessons_created']++;
            } elseif (in_array($existing->status, [ContentStatus::Draft->value, ContentStatus::AwaitingReview->value], true)) {
                $before = self::canonical($existing->only(array_keys($content + $structure)));
                $existing->fill($content + $structure);
                if (self::canonical($existing->only(array_keys($content + $structure))) !== $before) {
                    $existing->save();
                    $stats['lessons_updated']++;
                }
            } else {
                $stats['lessons_kept']++;
            }
            $lessonIds[$slug] = $existing->id;
        }

        foreach ($pack['lessons'] as $lesson) {
            $slug = Cast::str($lesson['slug']);
            $ids = [];
            foreach ((array) ($lesson['prerequisites'] ?? []) as $prerequisite) {
                if (isset($lessonIds[Cast::str($prerequisite)])) {
                    $ids[] = $lessonIds[Cast::str($prerequisite)];
                }
            }
            LearningLesson::withoutGlobalScopes()->whereKey($lessonIds[$slug])->whereIn('status', [ContentStatus::Draft->value, ContentStatus::AwaitingReview->value])->update(['prerequisite_ids' => json_encode($ids, JSON_THROW_ON_ERROR)]);
        }
    }

    /** Poredak kljuceva jsonb kolona nije stabilan, pa se sadrzaj poredi u kanonskom obliku. */
    private static function canonical(mixed $value): string
    {
        $sort = function (mixed $v) use (&$sort): mixed {
            if (! is_array($v)) {
                return $v;
            }
            $v = array_map($sort, $v);
            if (! array_is_list($v)) {
                ksort($v);
            }

            return $v;
        };

        return json_encode($sort($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
