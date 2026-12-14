<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Autoskola (tenant/koran tenant konteksta). Ovaj model NE koristi BelongsToTenant.
 *
 * @property string $id
 * @property string $legal_name
 * @property string $public_name
 * @property string $country_code
 * @property string|null $subdivision_code
 * @property string $status
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, OrganizationMembership> $memberships
 * @property-read Collection<int, Location> $locations
 * @property-read Collection<int, Instructor> $instructors
 * @property-read Collection<int, Vehicle> $vehicles
 * @property-read Collection<int, Student> $students
 * @property-read Collection<int, Enrollment> $enrollments
 * @property-read Collection<int, Lesson> $lessons
 * @property-read Collection<int, Exam> $exams
 */
class Organization extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'legal_name', 'public_name', 'country_code', 'subdivision_code', 'city', 'city_id', 'status',
        'subscription_plan', 'subscription_status', 'subscription_amount', 'subscription_currency', 'subscription_period_ends_on',
    ];

    protected $hidden = [
        'subscription_plan', 'subscription_status', 'subscription_amount', 'subscription_currency', 'subscription_period_ends_on',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'subscription_amount' => 'decimal:2', 'subscription_period_ends_on' => 'immutable_date', 'verified_at' => 'immutable_datetime'];
    }

    /** @return HasMany<OrganizationMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    /** @return HasMany<Location, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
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

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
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
