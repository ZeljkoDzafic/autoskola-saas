<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Globalna tabela `profile_claims` (FORCE RLS; pristup samo kroz javne forme ili platform_operations kontekst).
 *
 * @property string $id
 */
final class ProfileClaim extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $table = 'profile_claims';

    /** @var list<string> */
    protected $fillable = ['profile_id', 'contact_name', 'contact_email', 'contact_phone', 'proof', 'status', 'organization_id', 'decided_by', 'decided_at'];
}
