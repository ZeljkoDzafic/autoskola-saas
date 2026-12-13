<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Cast;
use App\Support\Tenancy\BelongsToTenantOrPlatform;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Poglavlje kursa.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string $course_id
 * @property string $slug
 * @property string $title
 * @property string|null $summary
 * @property array<string, array<string, string>>|null $translations
 * @property int $sort_order
 */
final class LearningChapter extends Model
{
    use BelongsToTenantOrPlatform, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = ['organization_id', 'course_id', 'slug', 'title', 'summary', 'translations', 'sort_order'];

    protected function casts(): array
    {
        return ['translations' => 'array', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<LearningCourse, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(LearningCourse::class, 'course_id');
    }

    /** @return HasMany<LearningLesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(LearningLesson::class, 'chapter_id')->orderBy('sort_order');
    }

    public function localized(string $field, ?string $locale = null): string
    {
        return Localized::pick($this->translations, $locale ?? app()->getLocale(), $field, Cast::str($this->getAttribute($field)));
    }
}
