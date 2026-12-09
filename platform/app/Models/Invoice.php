<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FiscalJurisdiction;
use App\Enums\InvoiceStatus;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Racun za polaznika u okviru jedne autoskole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $invoice_number
 * @property InvoiceStatus $invoice_status
 * @property CarbonImmutable $issued_on
 * @property CarbonImmutable|null $due_on
 * @property float $amount
 * @property string|null $currency
 * @property string|null $fiscal_receipt_number
 * @property FiscalJurisdiction|null $fiscal_jurisdiction
 * @property CarbonImmutable|null $fiscalized_at
 * @property array<string, scalar|null>|null $fiscal_payload
 * @property-read Organization $organization
 * @property-read Student $student
 * @property-read HasMany<int, Payment> $payments
 */
class Invoice extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'student_id', 'invoice_number', 'invoice_status',
        'issued_on', 'due_on', 'amount', 'currency', 'description', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'invoice_status' => InvoiceStatus::class,
            'issued_on' => 'immutable_datetime',
            'due_on' => 'immutable_datetime',
            'amount' => 'decimal:2',
            'fiscal_jurisdiction' => FiscalJurisdiction::class,
            'fiscalized_at' => 'immutable_datetime',
            'fiscal_payload' => 'array',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
