<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Authorization\InstructorVisibilityScope;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Grupni čas teorijske nastave (raspored) jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $instructor_id
 * @property string $location_id
 * @property string $title
 * @property string $category
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int $capacity
 * @property-read Organization $organization
 * @property-read Instructor $instructor
 * @property-read Location $location
 * @property-read HasMany<int, TheoryClassAttendee> $attendees
 */
final class TheoryClass extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'instructor_id', 'location_id', 'title', 'category', 'starts_at', 'ends_at', 'capacity', 'group_label',
    ];

    protected static function booted(): void
    {
        self::addGlobalScope(new InstructorVisibilityScope('column'));
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'capacity' => 'integer',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Instructor, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return HasMany<TheoryClassAttendee, $this> */
    public function attendees(): HasMany
    {
        return $this->hasMany(TheoryClassAttendee::class);
    }
}
