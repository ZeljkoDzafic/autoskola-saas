<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Napredak polaznika po temi: otvoreno, procitano, najbolji rezultat kviza i polozen kviz.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $lesson_id
 * @property int $lesson_version
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable $last_opened_at
 * @property CarbonImmutable|null $read_at
 * @property int $quiz_attempts
 * @property int|null $quiz_best_percent
 * @property CarbonImmutable|null $quiz_passed_at
 */
final class LearningProgress extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $table = 'learning_progress';

    /** @var list<string> */
    protected $fillable = ['organization_id', 'student_id', 'lesson_id', 'lesson_version', 'started_at', 'last_opened_at', 'read_at', 'quiz_attempts', 'quiz_best_percent', 'quiz_passed_at'];

    protected function casts(): array
    {
        return [
            'lesson_version' => 'integer', 'quiz_attempts' => 'integer', 'quiz_best_percent' => 'integer',
            'started_at' => 'immutable_datetime', 'last_opened_at' => 'immutable_datetime', 'read_at' => 'immutable_datetime', 'quiz_passed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
