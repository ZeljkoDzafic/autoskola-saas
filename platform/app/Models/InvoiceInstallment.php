<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Rata plana placanja jedne fakture.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $invoice_id
 * @property int $position
 * @property CarbonImmutable $due_on
 * @property string $amount
 */
class InvoiceInstallment extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'invoice_id', 'position', 'due_on', 'amount'];

    protected function casts(): array
    {
        return ['due_on' => 'immutable_date', 'amount' => 'decimal:2'];
    }
}
