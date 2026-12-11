<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Globalna tabela `content_reports` (FORCE RLS; pristup samo kroz javne forme ili platform_operations kontekst).
 *
 * @property string $id
 */
final class ContentReport extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $table = 'content_reports';

    /** @var list<string> */
    protected $fillable = ['kind', 'reference', 'message', 'contact_email', 'status', 'handled_at'];
}
