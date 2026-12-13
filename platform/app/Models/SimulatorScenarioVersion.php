<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Starije izdanje scenarija sa pravilima bodovanja (retired_at = kad je zamijenjeno novijim). Prima sesije starih klijenata i boduje ih po SVOJIM pravilima.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $scenario_id
 * @property string $scenario_key
 * @property string $scenario_version
 * @property string $ruleset_key
 * @property string $ruleset_version
 * @property bool $ruleset_official
 * @property int $fail_at_points
 * @property array<string, array{points: int, critical: bool, lesson?: string}> $violation_rules
 */
class SimulatorScenarioVersion extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'scenario_id', 'scenario_key', 'scenario_version', 'ruleset_key', 'ruleset_version', 'ruleset_official', 'fail_at_points', 'violation_rules'];

    protected function casts(): array
    {
        return ['ruleset_official' => 'boolean', 'fail_at_points' => 'integer', 'violation_rules' => 'array'];
    }
}
