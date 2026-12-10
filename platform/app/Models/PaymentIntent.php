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
 * @property string $invoice_id
 * @property string $student_id
 * @property int|null $installment_position
 * @property string $provider
 * @property string $order_number
 * @property string $amount
 * @property string $currency
 * @property string $status
 * @property string|null $provider_reference
 * @property string|null $payment_id
 * @property CarbonImmutable|null $completed_at
 */
final class PaymentIntent extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'invoice_id', 'student_id', 'installment_position', 'provider', 'order_number', 'amount', 'currency',
        'status', 'provider_reference', 'payment_id', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'completed_at' => 'immutable_datetime', 'installment_position' => 'integer'];
    }
}
