<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Globalna tabela `directory_profiles` (FORCE RLS; pristup samo kroz javne forme ili platform_operations kontekst).
 *
 * @property string $id
 */
final class DirectoryProfile extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $table = 'directory_profiles';

    /** @var list<string> */
    protected $fillable = ['name', 'city', 'city_id', 'municipality', 'entity', 'canton', 'address', 'phone', 'email', 'website', 'categories', 'status', 'claimed_organization_id', 'verified_at', 'updated_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
