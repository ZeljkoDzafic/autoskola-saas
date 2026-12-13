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
 * Serija sedmicnih termina voznje jednog upisa (raspored je interna stvar skole).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $enrollment_id
 * @property string $instructor_id
 * @property string $vehicle_id
 * @property CarbonImmutable $first_starts_at
 * @property int $duration_minutes
 * @property int $weeks
 * @property string $weekdays
 * @property string|null $created_by
 * @property-read Enrollment $enrollment
 */
final class LessonSeries extends Model
{
    use BelongsToTenant, HasUuids;

    protected $table = 'lesson_series';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'enrollment_id', 'instructor_id', 'vehicle_id', 'first_starts_at', 'duration_minutes', 'weeks', 'weekdays', 'created_by'];

    protected function casts(): array
    {
        return ['first_starts_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'series_id');
    }
}
