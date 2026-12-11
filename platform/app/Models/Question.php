<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jedno pitanje iz banke pitanja (teorija ispita).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $question_bank_id
 * @property string $category
 * @property string $area
 * @property string $question_text
 * @property string $correct_answer
 * @property string|null $explanation
 * @property string|null $image
 * @property bool $is_published
 * @property bool $legal_review
 * @property int $points
 * @property string|null $import_batch_id
 * @property-read Organization $organization
 * @property-read QuestionBank $questionBank
 * @property-read HasMany<int, QuestionOption> $options
 */
final class Question extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'question_bank_id', 'category', 'area', 'question_text', 'correct_answer', 'explanation',
        'image', 'is_published', 'legal_review', 'import_batch_id', 'unpublished_at', 'points',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'legal_review' => 'boolean', 'unpublished_at' => 'immutable_datetime', 'points' => 'integer'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<QuestionBank, $this> */
    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    /** @return HasMany<QuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
    }
}
