<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Globalna tabela `profile_removal_requests` (FORCE RLS; pristup samo kroz javne forme ili platform_operations kontekst).
 *
 * @property string $id
 */
final class ProfileRemovalRequest extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $table = 'profile_removal_requests';

    /** @var list<string> */
    protected $fillable = ['profile_id', 'kind', 'contact_email', 'message', 'status', 'handled_at'];
}
