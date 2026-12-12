<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Scenarij iz kataloga skole sa ugradjenim pravilima bodovanja (ruleset).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $key
 * @property string $version
 * @property string $title
 * @property string|null $description
 * @property string $category
 * @property int $difficulty
 * @property string $ruleset_key
 * @property string $ruleset_version
 * @property bool $ruleset_official
 * @property int $fail_at_points
 * @property array<string, array{points: int, critical: bool}> $violation_rules
 * @property bool $is_active
 */
class SimulatorScenario extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'key', 'version', 'title', 'description', 'category', 'difficulty', 'ruleset_key', 'ruleset_version', 'ruleset_official', 'fail_at_points', 'violation_rules', 'is_active'];

    protected function casts(): array
    {
        return ['difficulty' => 'integer', 'ruleset_official' => 'boolean', 'fail_at_points' => 'integer', 'violation_rules' => 'array', 'is_active' => 'boolean'];
    }
}
