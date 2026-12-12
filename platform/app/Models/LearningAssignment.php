<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Obavezna tema koju skola dodjeljuje polazniku.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $lesson_id
 * @property string|null $assigned_by
 * @property CarbonImmutable|null $due_on
 * @property string|null $note
 * @property-read Student $student
 * @property-read LearningLesson|null $lesson
 */
final class LearningAssignment extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'student_id', 'lesson_id', 'assigned_by', 'due_on', 'note'];

    protected function casts(): array
    {
        return ['due_on' => 'immutable_date'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<LearningLesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LearningLesson::class, 'lesson_id');
    }
}
