<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Learning\ContentStatus;
use App\Domain\Learning\LessonBlocks;
use App\Support\Cast;
use App\Support\Tenancy\BelongsToTenantOrPlatform;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tema (lekcija teorije) sa blokovima sadrzaja. organization_id NULL = pocetni paket platforme.
 * Blokovi su u Filament Builder obliku: lista [{type, data}].
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string $course_id
 * @property string|null $chapter_id
 * @property string $slug
 * @property string $title
 * @property string|null $summary
 * @property int|null $estimated_minutes
 * @property list<array{type: string, data: array<string, mixed>}>|null $blocks
 * @property list<string>|null $question_areas
 * @property list<string>|null $prerequisite_ids
 * @property string|null $simulator_scenario
 * @property string|null $review_note
 * @property array<string, array<string, mixed>>|null $translations
 * @property int $sort_order
 * @property string $status
 * @property int $version
 * @property string|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $published_at
 * @property-read LearningCourse $course
 * @property-read LearningChapter|null $chapter
 */
final class LearningLesson extends Model
{
    use BelongsToTenantOrPlatform, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var array<string, mixed> */
    protected $attributes = ['version' => 1, 'status' => 'draft', 'sort_order' => 0];

    /** Izmjena ovih polja je izmjena sadrzaja: verzija raste, snimak ide u historiju, a objavljena tema se vraca na nacrt. */
    public const array CONTENT_FIELDS = ['title', 'summary', 'blocks', 'question_areas'];

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'course_id', 'chapter_id', 'slug', 'title', 'summary', 'estimated_minutes', 'blocks', 'question_areas',
        'prerequisite_ids', 'simulator_scenario', 'review_note', 'translations', 'sort_order', 'status', 'version',
        'reviewed_by', 'reviewed_at', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'blocks' => 'array', 'question_areas' => 'array', 'prerequisite_ids' => 'array', 'translations' => 'array',
            'sort_order' => 'integer', 'version' => 'integer', 'estimated_minutes' => 'integer',
            'reviewed_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime',
        ];
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published->value;
    }

    /** Tekst jos sadrzi [PROVJERA] oznaku: tema ne moze biti odobrena ni objavljena. */
    public function needsVerification(): bool
    {
        return LessonBlocks::containsVerificationMarker($this->title, $this->summary, $this->blocks ?? []);
    }

    /** @return BelongsTo<LearningCourse, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(LearningCourse::class, 'course_id');
    }

    /** @return BelongsTo<LearningChapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(LearningChapter::class, 'chapter_id');
    }

    public function localized(string $field, ?string $locale = null): string
    {
        return Localized::pick($this->translations, $locale ?? app()->getLocale(), $field, Cast::str($this->getAttribute($field)));
    }

    /**
     * Blokovi za prikaz: prijevod blokova ako postoji (isti oblik), inace izvorni srpski.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function localizedBlocks(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $translated = $this->translations[$locale]['blocks'] ?? null;
        $blocks = is_array($translated) && $translated !== [] ? $translated : ($this->blocks ?? []);

        return LessonBlocks::normalize($blocks);
    }
}
