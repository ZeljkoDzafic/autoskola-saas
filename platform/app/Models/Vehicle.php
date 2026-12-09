<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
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
    ];

    protected function casts(): array
    {
        return ['has_dual_controls' => 'boolean'];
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
