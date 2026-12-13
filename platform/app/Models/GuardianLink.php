<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Read-only pristup roditelja/staratelja napretku maloljetnog polaznika (T-22).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $guardian_name
 * @property string|null $guardian_email
 * @property string $relationship
 * @property string $consent_basis
 * @property string $notice_version
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $last_used_at
 */
final class GuardianLink extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'guardian_name', 'guardian_email', 'relationship', 'consent_basis', 'notice_version',
        'consent_recorded_by', 'notify_deadlines', 'token_hash', 'expires_at', 'revoked_at', 'last_used_at',
    ];

    protected function casts(): array
    {
        return ['notify_deadlines' => 'boolean', 'expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime', 'last_used_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
