<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Banka pitanja za teorijski ispit po kategoriji (A, B, C, D, ...).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $category
 * @property string|null $description
 * @property bool $is_active
 * @property string $source_type
 * @property string|null $source_name
 * @property string|null $license_name
 * @property string|null $source_version
 * @property int $exam_question_count
 * @property int $exam_minutes
 * @property int $pass_percent
 * @property int $version
 * @property bool $allow_multiple_correct
 * @property bool $weighted_scoring
 * @property-read Organization $organization
 * @property-read HasMany<int, Question> $questions
 */
final class QuestionBank extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'name', 'category', 'description', 'is_active',
        'source_type', 'source_name', 'license_name', 'source_version', 'exam_question_count', 'exam_minutes', 'pass_percent', 'version',
        'allow_multiple_correct', 'weighted_scoring',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'exam_question_count' => 'integer', 'exam_minutes' => 'integer', 'pass_percent' => 'integer', 'version' => 'integer', 'allow_multiple_correct' => 'boolean', 'weighted_scoring' => 'boolean'];
    }

    public const array SOURCE_TYPES = ['school_own', 'licensed', 'open_license'];

    public function hasDeclaredSource(): bool
    {
        return ($this->source_type ?? 'unspecified') !== 'unspecified';
    }

    /** Kratka oznaka izvora za prikaz (nikad "sluzbena pitanja"): "Izvor: X · Licenca: Y · v1". */
    public function sourceLabel(): string
    {
        if (! $this->hasDeclaredSource()) {
            return __('questionbank.source.unspecified');
        }

        return collect([
            __('questionbank.source.label', ['name' => $this->source_name]),
            $this->license_name !== null ? __('questionbank.source.license', ['name' => $this->license_name]) : null,
            $this->source_version !== null ? __('questionbank.source.version', ['name' => $this->source_version]) : null,
        ])->filter()->implode(' · ');
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
