<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dodjela scenarija polazniku (instruktor/skola).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $scenario_id
 * @property string|null $assigned_by
 * @property string|null $simulator_booking_id
 * @property CarbonImmutable|null $due_on
 * @property int $required_passes
 * @property string|null $note
 * @property string $status
 * @property-read Student $student
 * @property-read SimulatorScenario $scenario
 */
class SimulatorAssignment extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'student_id', 'scenario_id', 'assigned_by', 'simulator_booking_id', 'due_on', 'required_passes', 'note', 'status'];

    protected static function booted(): void
    {
        self::creating(function (self $assignment): void {
            $assignment->assigned_by ??= auth()->id() === null ? null : (string) auth()->id();
            $assignment->status ??= 'active';
        });
    }

    protected function casts(): array
    {
        return ['due_on' => 'immutable_date', 'required_passes' => 'integer'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SimulatorScenario, $this> */
    public function scenario(): BelongsTo
    {
        return $this->belongsTo(SimulatorScenario::class);
    }
}
