<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Odgovor polaznika na jedno pitanje unutar test pokusa.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $test_attempt_id
 * @property string $question_id
 * @property string|null $option_id
 * @property bool $is_correct
 * @property list<string>|null $selected_option_ids
 * @property-read Organization $organization
 * @property-read TestAttempt $testAttempt
 * @property-read Question $question
 * @property-read QuestionOption|null $option
 */
final class TestAnswer extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'test_attempt_id', 'question_id', 'option_id', 'is_correct', 'selected_option_ids',
    ];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'selected_option_ids' => 'array'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<TestAttempt, $this> */
    public function testAttempt(): BelongsTo
    {
        return $this->belongsTo(TestAttempt::class);
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** @return BelongsTo<QuestionOption, $this> */
    public function option(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class);
    }
}
