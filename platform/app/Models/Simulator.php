<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Simulator vožnje (fizički uređaj) jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string|null $location_id
 * @property string $status
 * @property-read Organization $organization
 * @property-read Location|null $location
 * @property-read HasMany<int, SimulatorBooking> $bookings
 */
final class Simulator extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'name', 'location_id', 'status',
    ];

    protected function casts(): array
    {
        return [];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return HasMany<SimulatorBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(SimulatorBooking::class);
    }
}