<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Polaznik koji je sam usao u sedmicnu rang listu pod pseudonimom (opt-in). Ime se nikad ne prikazuje drugim polaznicima.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $pseudonym
 * @property CarbonImmutable $opted_in_at
 */
final class LeaderboardParticipant extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'student_id', 'pseudonym', 'opted_in_at'];

    protected function casts(): array
    {
        return ['opted_in_at' => 'immutable_datetime'];
    }
}
