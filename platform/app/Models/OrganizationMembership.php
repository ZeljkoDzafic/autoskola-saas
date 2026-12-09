<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Clanstvo korisnika u jednoj autoskoli sa ulogom i dozvolama (JSONB).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $user_id
 * @property string $role
 * @property array $permissions
 * @property string $active_from
 * @property string|null $active_until
 * @property-read User $user
 * @property-read Organization $organization
 */
class OrganizationMembership extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'user_id', 'role', 'permissions', 'active_from', 'active_until',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'active_from' => 'date',
            'active_until' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
