<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only audit log (particionisan po created_at). Nikad se menja ili brise.
 *
 * @property string $id
 * @property string|null $actor_user_id
 * @property string|null $acting_organization_id
 * @property string $action
 * @property string $resource_type
 * @property string|null $resource_id
 * @property string $result
 * @property array $context
 * @property CarbonImmutable $created_at
 */
class AccessAuditLog extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'actor_user_id', 'acting_organization_id', 'action', 'resource_type',
        'resource_id', 'result', 'context',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
