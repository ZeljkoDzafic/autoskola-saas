<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Evidencija pravog ispita koju vodi skola (datum, rezultat, oznaka komisije bez licnih podataka, pokusaj). NIJE sluzbeni dokument.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string|null $enrollment_id
 * @property string|null $exam_id
 * @property string $kind
 * @property int $attempt_no
 * @property CarbonImmutable $taken_on
 * @property string $result
 * @property int|null $score
 * @property string|null $committee_ref
 * @property string|null $note
 * @property string|null $recorded_by
 * @property-read Student $student
 */
class RealExamRecord extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'student_id', 'enrollment_id', 'exam_id', 'kind', 'attempt_no', 'taken_on', 'result', 'score', 'committee_ref', 'note', 'recorded_by'];

    protected static function booted(): void
    {
        self::creating(function (self $record): void {
            // Redni broj pokusaja se racuna sam (prethodni zapisi iste vrste za polaznika + 1) kad nije unesen.
            if (! isset($record->attributes['attempt_no'])) {
                $record->attempt_no = 1 + (int) DB::table('real_exam_records')->where('organization_id', $record->organization_id)
                    ->where('student_id', $record->student_id)->where('kind', $record->kind)->count();
            }
            $record->recorded_by ??= auth()->id() === null ? null : (string) auth()->id();
        });
    }

    protected function casts(): array
    {
        return ['taken_on' => 'immutable_date', 'attempt_no' => 'integer', 'score' => 'integer'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
