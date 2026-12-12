<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Cast;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rok polaznika (ljekarsko uvjerenje, upis, rok za ispit...). Cuva se samo tip, datum i kratka biljeska; nikad sadrzaj ni dijagnoza dokumenta.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string|null $enrollment_id
 * @property string $kind
 * @property string|null $label
 * @property CarbonImmutable $due_on
 * @property string|null $note
 * @property CarbonImmutable|null $done_at
 * @property string|null $school_notified_level
 * @property string|null $exam_id
 * @property CarbonImmutable|null $guardian_notified_at
 * @property-read Student $student
 */
class StudentDeadline extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'student_id', 'enrollment_id', 'kind', 'label', 'due_on', 'note', 'done_at', 'school_notified_level', 'school_notified_at', 'exam_id', 'guardian_notified_at'];

    protected static function booted(): void
    {
        // Rok vezan za konkretan ispit uvijek prati datum tog ispita (datum se ne unosi dvaput).
        self::saving(function (self $deadline): void {
            if ($deadline->exam_id !== null && ($deadline->isDirty('exam_id') || ! $deadline->exists)) {
                $scheduled = Exam::query()->where('organization_id', $deadline->organization_id)->whereKey($deadline->exam_id)->value('scheduled_at');
                if ($scheduled !== null) {
                    $deadline->due_on = CarbonImmutable::parse(Cast::str($scheduled))->setTimezone(config()->string('app.timezone'))->startOfDay();
                }
            }
        });

        // Promjena datuma ili ponovno otvaranje roka vraca obavijest skoli na pocetak.
        self::updating(function (self $deadline): void {
            if ($deadline->isDirty('due_on') || ($deadline->isDirty('done_at') && $deadline->done_at === null)) {
                $deadline->school_notified_level = null;
                $deadline->school_notified_at = null;
                $deadline->guardian_notified_at = null;
            }
        });
    }

    protected function casts(): array
    {
        return ['due_on' => 'immutable_date', 'done_at' => 'immutable_datetime', 'school_notified_at' => 'immutable_datetime', 'guardian_notified_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
