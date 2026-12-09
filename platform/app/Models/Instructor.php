<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Instruktor vožnje vezan za jednu autoskolu.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $user_id
 * @property string $display_name
 * @property string $status
 * @property string|null $license_number
 * @property-read Organization $organization
 * @property-read Location|null $location
 * @property-read User|null $user
 * @property-read HasMany<int, Lesson> $lessons
 * @property-read HasMany<int, Exam> $exams
 */
class Instructor extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'user_id', 'display_name', 'status', 'license_number', 'location_id',
        'email', 'phone', 'license_expires_on', 'hired_on', 'notes',
    ];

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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
