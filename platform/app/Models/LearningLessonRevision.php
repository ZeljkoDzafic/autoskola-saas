<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Snimak teme u jednoj verziji.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string $lesson_id
 * @property int $version
 * @property string $title
 * @property list<array{type: string, data: array<string, mixed>}> $blocks
 * @property string $status
 */
final class LearningLessonRevision extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'lesson_id', 'version', 'title', 'blocks', 'status', 'changed_by'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'version' => 'integer'];
    }
}
