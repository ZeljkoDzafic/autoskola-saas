<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Praćenje progresa polaznika po kategoriji vozačke dozvole (odometar).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $category
 * @property int $lessons_completed
 * @property int $theory_hours
 * @property int $simulator_hours
 * @property int $tests_passed
 * @property int $tests_failed
 * @property CarbonImmutable|null $last_activity_at
 * @property-read Organization $organization
 * @property-read Student $student
 */
final class StudentProgress extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'category', 'lessons_completed', 'theory_hours',
        'simulator_hours', 'tests_passed', 'tests_failed', 'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'lessons_completed' => 'integer',
            'theory_hours' => 'integer',
            'simulator_hours' => 'integer',
            'tests_passed' => 'integer',
            'tests_failed' => 'integer',
            'last_activity_at' => 'immutable_datetime',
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
}
