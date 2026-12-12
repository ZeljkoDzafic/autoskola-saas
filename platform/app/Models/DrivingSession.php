<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Voznja u stvarnom autu: datum, trajanje, instruktor, vozilo, rute/teme, ocjene vjestina 1-5, napomene i potpisi.
 * Ako je vezana za termin (`lesson_id`), minute vec broji termin pa se ne dupliraju u uslovima za ispit.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string|null $enrollment_id
 * @property string|null $instructor_id
 * @property string|null $vehicle_id
 * @property string|null $lesson_id
 * @property CarbonImmutable $driven_on
 * @property int $duration_minutes
 * @property string|null $route_notes
 * @property list<string> $topics
 * @property array<string, int> $skill_ratings
 * @property string|null $notes
 * @property CarbonImmutable|null $instructor_signed_at
 * @property string|null $instructor_signed_by
 * @property string|null $signature_hash
 * @property CarbonImmutable|null $student_signed_at
 * @property string|null $student_signed_by
 * @property-read Student $student
 * @property-read Instructor|null $instructor
 * @property-read Vehicle|null $vehicle
 */
class DrivingSession extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'enrollment_id', 'instructor_id', 'vehicle_id', 'lesson_id', 'driven_on', 'duration_minutes', 'route_notes', 'topics', 'skill_ratings', 'notes',
        'instructor_signed_at', 'instructor_signed_by', 'signature_hash', 'student_signed_at', 'student_signed_by', 'created_by',
    ];

    protected static function booted(): void
    {
        self::saving(function (self $session): void {
            // Samo poznate vjestine i teme, ocjene 1-5 (prazno = nije ocjenjivano).
            /** @var list<string> $knownSkills */
            $knownSkills = config()->array('simulator.skills', []);
            /** @var list<string> $knownTopics */
            $knownTopics = config()->array('simulator.driving_topics', []);
            $skills = [];
            /** @var array<string, mixed> $given */
            $given = (array) $session->skill_ratings;
            foreach ($given as $skill => $rating) {
                if (in_array($skill, $knownSkills, true) && is_numeric($rating) && (int) $rating >= 1 && (int) $rating <= 5) {
                    $skills[$skill] = (int) $rating;
                }
            }
            $session->skill_ratings = $skills;
            /** @var list<string> $topics */
            $topics = (array) $session->topics;
            $session->topics = array_values(array_intersect($topics, $knownTopics));

            $organizationId = $session->organization_id;
            if ($session->enrollment_id === null) {
                $active = DB::table('enrollments')->where('organization_id', $organizationId)->where('student_id', $session->student_id)->where('status', 'active')->pluck('id');
                $session->enrollment_id = $active->count() === 1 && is_string($active->first()) ? $active->first() : null;
            }
            if ($session->lesson_id !== null) {
                $matches = DB::table('lessons')->join('enrollments', 'enrollments.id', '=', 'lessons.enrollment_id')->where('lessons.organization_id', $organizationId)
                    ->where('enrollments.organization_id', $organizationId)->where('lessons.id', $session->lesson_id)->where('enrollments.student_id', $session->student_id)->exists();
                if (! $matches) {
                    throw new InvalidArgumentException('Termin ne pripada polazniku.');
                }
            }
            $session->created_by ??= auth()->id() === null ? null : (string) auth()->id();
        });
    }

    protected function casts(): array
    {
        return [
            'driven_on' => 'immutable_date', 'duration_minutes' => 'integer', 'topics' => 'array', 'skill_ratings' => 'array',
            'instructor_signed_at' => 'immutable_datetime', 'student_signed_at' => 'immutable_datetime',
        ];
    }

    public function isSigned(): bool
    {
        return $this->instructor_signed_at !== null;
    }

    /** Prosjek ocjena vjestina (null kad nema ocjena). */
    public function averageRating(): ?float
    {
        $ratings = array_values($this->skill_ratings);

        return $ratings === [] ? null : round(array_sum($ratings) / count($ratings), 1);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Instructor, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
