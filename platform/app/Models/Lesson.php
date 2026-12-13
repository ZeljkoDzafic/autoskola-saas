<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonStatus;
use App\Support\Authorization\InstructorVisibilityScope;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lekcija vožnje (termin) u okviru jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $enrollment_id
 * @property string $instructor_id
 * @property string $vehicle_id
 * @property string $lesson_status
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string|null $notes
 * @property string|null $series_id
 * @property-read Organization $organization
 * @property-read Enrollment $enrollment
 * @property-read Instructor $instructor
 * @property-read Vehicle $vehicle
 */
class Lesson extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'enrollment_id', 'instructor_id', 'vehicle_id',
        'lesson_status', 'starts_at', 'ends_at', 'notes',
        'attendance_status', 'booked_via', 'cancelled_at', 'cancelled_by', 'cancel_reason',
        'training_unit', 'km_start', 'km_end', 'series_id',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new InstructorVisibilityScope('column'));

        static::saving(function (Lesson $lesson): void {
            if ($lesson->exists && $lesson->isDirty('enrollment_id')) {
                $lesson->attendance_status = 'pending';
            }

            if ($lesson->isDirty('attendance_status')) {
                $recorded = $lesson->attendance_status !== 'pending';
                $lesson->attendance_recorded_at = $recorded ? now() : null;
                $lesson->attendance_recorded_by = $recorded ? auth()->id() : null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'lesson_status' => LessonStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'attendance_recorded_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** @return BelongsTo<Instructor, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
