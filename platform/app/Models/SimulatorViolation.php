<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Prekrsaj u sesiji simulatora (tip, vrijeme od pocetka sesije, opciona pozicija).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $session_id
 * @property string $type
 * @property float|string $t_s
 * @property float|string|null $z_m
 * @property int $points
 * @property string|null $note
 */
class SimulatorViolation extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'session_id', 'type', 't_s', 'z_m', 'points', 'note'];

    protected function casts(): array
    {
        return ['points' => 'integer'];
    }
}
