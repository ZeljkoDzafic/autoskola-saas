<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Prisustvo polaznika na teorijskom časou.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $theory_class_id
 * @property string $student_id
 * @property bool $attended
 * @property-read Organization $organization
 * @property-read TheoryClass $theoryClass
 * @property-read Student $student
 */
final class TheoryClassAttendee extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'theory_class_id', 'student_id', 'attended',
    ];

    protected function casts(): array
    {
        return ['attended' => 'boolean'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<TheoryClass, $this> */
    public function theoryClass(): BelongsTo
    {
        return $this->belongsTo(TheoryClass::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}