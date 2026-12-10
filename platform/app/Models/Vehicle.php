<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vozilo koje pripada jednoj autoskoli i se koristi za lekcije i prakticni ispit.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $location_id
 * @property string $license_plate
 * @property string $make
 * @property string $model
 * @property string $category
 * @property string $status
 * @property bool $has_dual_controls
 * @property CarbonInterface $registration_expiry
 * @property CarbonInterface|null $last_service_date
 * @property CarbonInterface|null $next_service_date
 * @property string $service_cost
 * @property string $fuel_capacity
 * @property string $current_fuel
 * @property string $fuel_cost
 * @property-read Organization $organization
 * @property-read Location $location
 * @property-read HasMany<int, Lesson> $lessons
 * @property-read HasMany<int, Exam> $exams
 */
class Vehicle extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'location_id', 'license_plate', 'make', 'model',
        'category', 'status', 'has_dual_controls', 'registration_expiry',
        'last_service_date', 'next_service_date', 'service_cost',
        'fuel_capacity', 'current_fuel', 'fuel_cost',
        'inspection_expiry', 'insurance_expiry', 'odometer_km', 'last_service_km', 'service_interval_km', 'service_interval_days',
    ];

    /** Dana prije isteka registracije kada se prikazuje upozorenje. */
    public const int REGISTRATION_WARNING_DAYS = 30;

    protected function casts(): array
    {
        return [
            'has_dual_controls' => 'boolean',
            'registration_expiry' => 'date',
            'inspection_expiry' => 'date',
            'insurance_expiry' => 'date',
            'odometer_km' => 'integer',
            'last_service_km' => 'integer',
            'service_interval_km' => 'integer',
            'service_interval_days' => 'integer',
            'last_service_date' => 'datetime',
            'next_service_date' => 'datetime',
            'service_cost' => 'decimal:2',
            'fuel_capacity' => 'decimal:2',
            'current_fuel' => 'decimal:2',
            'fuel_cost' => 'decimal:2',
        ];
    }

    /** Registracija je istekla ili istice u narednih REGISTRATION_WARNING_DAYS dana (ukljucujuci taj dan). */
    public function registrationNeedsAttention(?CarbonInterface $today = null): bool
    {
        $today ??= today();

        return $this->registration_expiry->lte($today->copy()->addDays(self::REGISTRATION_WARNING_DAYS));
    }

    public function registrationExpired(?CarbonInterface $today = null): bool
    {
        return $this->registration_expiry->lt($today ?? today());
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

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /** @return HasMany<Exam, $this> */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
