<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Authorization\InstructorVisibilityScope;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Upis polaznika u kategoriju vozačke dozvole u okviru jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $category
 * @property string $status
 * @property CarbonImmutable $enrolled_on
 * @property CarbonImmutable|null $requirements_signed_off_at
 * @property-read Organization $organization
 * @property-read Student $student
 * @property-read HasMany<int, Lesson> $lessons
 * @property-read HasMany<int, Exam> $exams
 */
class Enrollment extends Model
{
    use BelongsToTenant, HasUuids;
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'category', 'status', 'enrolled_on', 'training_minutes',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new InstructorVisibilityScope('enrollment'));
    }

    protected function casts(): array
    {
        return ['enrolled_on' => 'immutable_datetime', 'training_minutes' => 'integer', 'consumed_minutes' => 'integer', 'requirements_signed_off_at' => 'immutable_datetime'];
    }

    public function scopeWithTrainingBalance(Builder $query, string $organizationId): Builder
    {
        return $query->withSum([
            'lessons as consumed_minutes' => fn (Builder $lessons): Builder => $lessons
                ->where('organization_id', $organizationId)
                ->where('lesson_status', 'completed')
                ->whereNotIn('attendance_status', ['absent', 'excused']),
        ], DB::raw('ceil(extract(epoch from ends_at - starts_at) / 60)'));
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
