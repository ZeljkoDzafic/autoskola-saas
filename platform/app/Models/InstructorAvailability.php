<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Authorization\InstructorVisibilityScope;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sedmicni prozor raspolozivosti instruktora (ISO dan 1=ponedjeljak, lokalno vrijeme skole).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $instructor_id
 * @property int $weekday
 * @property string $starts_time
 * @property string $ends_time
 */
final class InstructorAvailability extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'instructor_id', 'weekday', 'starts_time', 'ends_time'];

    protected static function booted(): void
    {
        self::addGlobalScope(new InstructorVisibilityScope('column'));
    }

    /** @return BelongsTo<Instructor, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }
}
