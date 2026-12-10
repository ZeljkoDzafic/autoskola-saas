<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uplata na racun u okviru jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $invoice_id
 * @property PaymentStatus $payment_status
 * @property float $amount
 * @property CarbonImmutable $paid_on
 * @property string|null $reference
 * @property-read Organization $organization
 * @property-read Invoice $invoice
 */
class Payment extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'invoice_id', 'payment_status', 'amount', 'paid_on', 'reference',
    ];

    protected function casts(): array
    {
        return [
            'payment_status' => PaymentStatus::class,
            'paid_on' => 'immutable_datetime',
            'amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
