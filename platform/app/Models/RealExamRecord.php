<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
