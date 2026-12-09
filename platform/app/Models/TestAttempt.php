<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pokusaj polaganja testa (probni teorijski ispit) od polaznika.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $question_bank_id
 * @property string $status
 * @property int|null $score
 * @property int|null $max_score
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 * @property-read Organization $organization
 * @property-read Student $student
 * @property-read QuestionBank $questionBank
 * @property-read HasMany<int, TestAnswer> $answers
 */
final class TestAttempt extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'question_bank_id', 'status', 'score', 'max_score', 'started_at', 'finished_at', 'question_snapshot',
    ];

    protected $hidden = ['question_snapshot'];

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'score' => 'integer',
            'max_score' => 'integer',
            'question_snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<QuestionBank, $this> */
    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    /** @return HasMany<TestAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(TestAnswer::class);
    }
}
