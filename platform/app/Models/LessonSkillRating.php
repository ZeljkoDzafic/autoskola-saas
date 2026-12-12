<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Ocjena jedne vjestine na jednom terminu voznje (0 nije poceo, 1 uci, 2 samostalno). Interna evidencija skole, ne sluzbena.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $lesson_id
 * @property string $student_id
 * @property string $skill
 * @property int $level
 * @property string|null $rated_by
 * @property CarbonImmutable $rated_at
 */
final class LessonSkillRating extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'lesson_id', 'student_id', 'skill', 'level', 'rated_by', 'rated_at'];

    protected function casts(): array
    {
        return ['level' => 'integer', 'rated_at' => 'immutable_datetime'];
    }
}
