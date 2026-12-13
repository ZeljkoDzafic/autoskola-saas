<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Authorization\InstructorVisibilityScope;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Polaznik (kandidat) jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $user_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $jmbg
 * @property CarbonImmutable|null $date_of_birth
 * @property string|null $medical_certificate_path
 * @property string $locale
 * @property bool $review_reminder_opt_in
 * @property-read Organization $organization
 * @property-read User|null $user
 * @property-read HasMany<int, Enrollment> $enrollments
 * @property-read HasMany<int, Lesson> $lessons
 * @property-read HasMany<int, Exam> $exams
 * @property-read HasMany<int, SimulatorBooking> $simulatorBookings
 * @property-read HasMany<int, TheoryClassAttendee> $theoryClassAttendees
 * @property-read HasMany<int, TestAttempt> $testAttempts
 * @property-read HasMany<int, StudentProgress> $progress
 */
class Student extends Model
{
    use BelongsToTenant, HasUuids;
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'user_id', 'first_name', 'last_name', 'email', 'phone', 'jmbg',
        'date_of_birth', 'medical_certificate_path', 'locale',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new InstructorVisibilityScope('student'));
    }

    protected function casts(): array
    {
        return ['date_of_birth' => 'immutable_datetime', 'review_reminder_opt_in' => 'boolean'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    /** @return HasMany<SimulatorBooking, $this> */
    public function simulatorBookings(): HasMany
    {
        return $this->hasMany(SimulatorBooking::class);
    }

    /** @return HasMany<TheoryClassAttendee, $this> */
    public function theoryClassAttendees(): HasMany
    {
        return $this->hasMany(TheoryClassAttendee::class);
    }

    /** @return HasMany<TestAttempt, $this> */
    public function testAttempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    /** @return HasMany<StudentProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(StudentProgress::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
