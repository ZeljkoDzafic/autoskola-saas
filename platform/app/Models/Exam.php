<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExamStatus;
use App\Enums\ExamType;
use App\Support\Authorization\InstructorVisibilityScope;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ispit / test za polaganje (teoretski ili prakticni) u okviru jedne autoskole.
 * Ovo je kljucna funkcionalnost "opcija za polaganje testova".
 *
 * @property string $id
 * @property string $organization_id
 * @property string $enrollment_id
 * @property string $student_id
 * @property ExamType $exam_type
 * @property ExamStatus $exam_status
 * @property string|null $instructor_id
 * @property string|null $vehicle_id
 * @property CarbonImmutable $scheduled_at
 * @property CarbonImmutable|null $taken_at
 * @property int|null $score
 * @property int|null $max_score
 * @property string|null $result_notes
 * @property bool $certificate_issued
 * @property-read Organization $organization
 * @property-read Enrollment $enrollment
 * @property-read Student $student
 * @property-read Instructor|null $instructor
 * @property-read Vehicle|null $vehicle
 */
class Exam extends Model
{
    use BelongsToTenant, HasUuids;
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'enrollment_id', 'student_id', 'exam_type', 'exam_status',
        'instructor_id', 'vehicle_id', 'scheduled_at', 'taken_at', 'score', 'max_score',
        'result_notes', 'certificate_issued',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new InstructorVisibilityScope('column'));

        static::saving(function (Exam $exam): void {
            if (! $exam->isDirty('enrollment_id') || $exam->isDirty('student_id')) {
                return;
            }

            $exam->student_id = Enrollment::query()
                ->where('organization_id', $exam->organization_id)
                ->findOrFail($exam->enrollment_id)
                ->student_id;
        });

        // Rokovi vezani za ovaj ispit prate njegov datum; odrzan ispit (polozen, pao, nije dosao) zatvara rok.
        static::saved(function (Exam $exam): void {
            if ($exam->wasRecentlyCreated || (! $exam->wasChanged('scheduled_at') && ! $exam->wasChanged('exam_status'))) {
                return;
            }
            $held = in_array($exam->exam_status, [ExamStatus::Passed, ExamStatus::Failed, ExamStatus::NoShow], true);
            StudentDeadline::query()->where('organization_id', $exam->organization_id)->where('exam_id', $exam->id)->get()->each(function (StudentDeadline $deadline) use ($exam, $held): void {
                $deadline->due_on = $exam->scheduled_at->setTimezone(config()->string('app.timezone'))->startOfDay();
                if ($held && $deadline->done_at === null) {
                    $deadline->done_at = now();
                }
                $deadline->save();
            });
        });
    }

    protected function casts(): array
    {
        return [
            'exam_type' => ExamType::class,
            'exam_status' => ExamStatus::class,
            'scheduled_at' => 'immutable_datetime',
            'taken_at' => 'immutable_datetime',
            'score' => 'integer',
            'max_score' => 'integer',
            'certificate_issued' => 'boolean',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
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

    public function isPassed(): bool
    {
        return $this->exam_status === ExamStatus::Passed;
    }
}
