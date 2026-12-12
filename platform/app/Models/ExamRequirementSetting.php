<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Interni uslovi skole za prijavu ispita po kategoriji (NULL = uslov se ne trazi). Nisu sluzbeni propis.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $category
 * @property int|null $min_driving_minutes
 * @property numeric-string|null $min_theory_hours
 * @property int|null $min_simulator_minutes
 * @property int|null $min_simulator_passed_sessions
 * @property int|null $min_passed_practice_tests
 * @property bool $require_signoff
 * @property string|null $note
 */
class ExamRequirementSetting extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'category', 'min_driving_minutes', 'min_theory_hours', 'min_simulator_minutes', 'min_simulator_passed_sessions', 'min_passed_practice_tests', 'require_signoff', 'note'];

    protected function casts(): array
    {
        return [
            'min_driving_minutes' => 'integer', 'min_theory_hours' => 'decimal:1', 'min_simulator_minutes' => 'integer', 'min_simulator_passed_sessions' => 'integer',
            'min_passed_practice_tests' => 'integer', 'require_signoff' => 'boolean',
        ];
    }
}
