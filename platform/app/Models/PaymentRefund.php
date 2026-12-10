<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $payment_id
 * @property string $payment_intent_id
 * @property string $provider
 * @property string $amount
 * @property string $currency
 * @property string $status
 * @property string|null $reason
 * @property string|null $provider_reference
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $completed_at
 */
final class PaymentRefund extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'payment_id', 'payment_intent_id', 'provider', 'amount', 'currency', 'status', 'reason',
        'provider_reference', 'failure_reason', 'requested_by', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'completed_at' => 'immutable_datetime'];
    }
}
