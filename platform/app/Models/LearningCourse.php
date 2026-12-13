<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Learning\ContentStatus;
use App\Support\Cast;
use App\Support\Tenancy\BelongsToTenantOrPlatform;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kurs ucenja za jednu kategoriju dozvole (B prvo). organization_id NULL = pocetni paket platforme.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string $slug
 * @property string $category
 * @property string $title
 * @property string|null $summary
 * @property array<string, array<string, string>>|null $translations
 * @property int $sort_order
 * @property string $status
 * @property int $version
 * @property string|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $published_at
 * @property-read Collection<int, LearningChapter> $chapters
 * @property-read Collection<int, LearningLesson> $lessons
 */
final class LearningCourse extends Model
{
    use BelongsToTenantOrPlatform, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var array<string, mixed> */
    protected $attributes = ['version' => 1, 'status' => 'draft', 'sort_order' => 0];

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'slug', 'category', 'title', 'summary', 'translations', 'sort_order', 'status', 'version',
        'reviewed_by', 'reviewed_at', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'translations' => 'array', 'sort_order' => 'integer', 'version' => 'integer',
            'reviewed_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime',
        ];
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published->value;
    }

    /** @return HasMany<LearningChapter, $this> */
    public function chapters(): HasMany
    {
        return $this->hasMany(LearningChapter::class, 'course_id')->orderBy('sort_order');
    }

    /** @return HasMany<LearningLesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(LearningLesson::class, 'course_id')->orderBy('sort_order');
    }

    public function localized(string $field, ?string $locale = null): string
    {
        return Localized::pick($this->translations, $locale ?? app()->getLocale(), $field, Cast::str($this->getAttribute($field)));
    }
}
