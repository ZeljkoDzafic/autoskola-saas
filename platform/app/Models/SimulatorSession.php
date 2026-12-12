<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rezultat jedne sesije simulatora (web ili kokpit). Sadrzi samo student_id: bez licnih podataka.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $scenario_id
 * @property string|null $assignment_id
 * @property string|null $simulator_booking_id
 * @property string $client_session_id
 * @property string $source
 * @property string|null $station_id
 * @property string $scenario_key
 * @property string $scenario_version
 * @property string $ruleset_key
 * @property string $ruleset_version
 * @property CarbonImmutable $started_at
 * @property int $duration_s
 * @property int $points
 * @property bool $passed
 * @property string $content_hash
 * @property array<string, mixed>|null $replay_meta
 * @property-read SimulatorScenario $scenario
 * @property-read Collection<int, SimulatorViolation> $violations
 */
class SimulatorSession extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'scenario_id', 'assignment_id', 'simulator_booking_id', 'client_session_id', 'source', 'station_id',
        'scenario_key', 'scenario_version', 'ruleset_key', 'ruleset_version', 'started_at', 'duration_s', 'points', 'passed', 'content_hash', 'replay_meta',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'duration_s' => 'integer', 'points' => 'integer', 'passed' => 'boolean', 'replay_meta' => 'array'];
    }

    /** @return BelongsTo<SimulatorScenario, $this> */
    public function scenario(): BelongsTo
    {
        return $this->belongsTo(SimulatorScenario::class);
    }

    /** @return HasMany<SimulatorViolation, $this> */
    public function violations(): HasMany
    {
        return $this->hasMany(SimulatorViolation::class, 'session_id');
    }
}
