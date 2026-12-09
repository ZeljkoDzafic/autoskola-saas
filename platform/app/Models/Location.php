<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lokacija / grana jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $timezone
 * @property array $address
 * @property bool $active
 * @property-read Organization $organization
 * @property-read HasMany<int, Instructor> $instructors
 * @property-read HasMany<int, Vehicle> $vehicles
 */
class Location extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'name', 'timezone', 'address', 'active',
    ];

    protected function casts(): array
    {
        return [
            'address' => 'array',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<Instructor, $this> */
    public function instructors(): HasMany
    {
        return $this->hasMany(Instructor::class);
    }

    /** @return HasMany<Vehicle, $this> */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }
}
