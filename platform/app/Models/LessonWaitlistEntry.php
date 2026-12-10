<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $enrollment_id
 * @property string $student_id
 * @property string|null $instructor_id
 * @property CarbonImmutable $window_from
 * @property CarbonImmutable $window_to
 * @property string $status
 * @property CarbonImmutable|null $notified_at
 */
final class LessonWaitlistEntry extends Model
{
    use BelongsToTenant, HasUuids;

    protected $table = 'lesson_waitlist';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'enrollment_id', 'student_id', 'instructor_id', 'window_from', 'window_to', 'status', 'notified_at'];

    protected function casts(): array
    {
        return ['window_from' => 'immutable_datetime', 'window_to' => 'immutable_datetime', 'notified_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
