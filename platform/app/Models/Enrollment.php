<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Upis polaznika u kategoriju vozačke dozvole u okviru jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $category
 * @property string $status
 * @property CarbonImmutable $enrolled_on
 * @property-read Organization $organization
 * @property-read Student $student
 * @property-read HasMany<int, Lesson> $lessons
 * @property-read HasMany<int, Exam> $exams
 */
class Enrollment extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'category', 'status', 'enrolled_on',
    ];

    protected function casts(): array
    {
        return ['enrolled_on' => 'immutable_datetime'];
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

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /** @return HasMany<Exam, $this> */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
