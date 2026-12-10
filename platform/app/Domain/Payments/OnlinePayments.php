<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Domain\Billing\Installments\InstallmentPlanService;
use App\Domain\Billing\Plans\EntitlementService;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentIntent;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Online uplata postojece fakture (cijelog preostalog iznosa ili prve neplacene rate). Callback je idempotentan:
 * intent se zakljucava, uplata nastaje samo jednom, a iznos i valuta moraju odgovarati namjeri.
 */
final class OnlinePayments
{
    public function __construct(private readonly PaymentGateway $gateway, private readonly InstallmentPlanService $installments) {}

    public function start(Student $student, Invoice $invoice, bool $installment = false): PaymentIntent
    {
        if (! $this->gateway->isUsable()) {
            throw new PaymentsDisabled('Online payments are disabled.');
        }
        app(EntitlementService::class)->assertFeature($student->organization_id, 'online_payments');
        if ($invoice->student_id !== $student->id || $invoice->organization_id !== $student->organization_id || $invoice->currency === null
            || ! in_array($invoice->invoice_status->value, ['issued', 'overdue'], true)) {
            throw new PaymentRejected('invoice');
        }

        $paid = InstallmentPlanService::money(Payment::query()->where('organization_id', $invoice->organization_id)
            ->where('invoice_id', $invoice->id)->where('payment_status', PaymentStatus::Paid->value)->sum('amount'));
        $amount = bcsub(InstallmentPlanService::money($invoice->amount), $paid, 2);
        $position = null;
        if ($installment) {
            $next = collect($this->installments->status($invoice))->first(fn (array $row): bool => $row['status'] !== 'paid');
            if ($next !== null) {
                $position = $next['position'];
                $amount = bcsub($next['amount'], $next['paid'], 2);
            }
        }
        if (bccomp($amount, '0', 2) <= 0) {
            throw new PaymentRejected('nothing_due');
        }

        return PaymentIntent::create([
            'organization_id' => $invoice->organization_id, 'invoice_id' => $invoice->id, 'student_id' => $student->id,
            'installment_position' => $position, 'provider' => $this->gateway->name(), 'order_number' => 'AS'.strtoupper(Str::random(18)),
            'amount' => $amount, 'currency' => $invoice->currency, 'status' => 'pending',
        ]);
    }

    /**
     * @param  array{order_number: string, status: 'approved'|'declined', amount_minor: int, currency: string, reference: string}  $result
     * @return 'paid'|'failed'|'duplicate'|'mismatch'
     */
    public function complete(string $organizationId, array $result): string
    {
        return DB::transaction(function () use ($organizationId, $result): string {
            $intent = PaymentIntent::query()->where('organization_id', $organizationId)->where('provider', $this->gateway->name())
                ->where('order_number', $result['order_number'])->lockForUpdate()->first() ?? throw new PaymentRejected('unknown_order');

            if ($intent->status !== 'pending') {
                return 'duplicate';
            }
            if ($result['status'] !== 'approved') {
                $intent->forceFill(['status' => 'failed', 'provider_reference' => $result['reference'], 'completed_at' => now()])->save();

                return 'failed';
            }
            if ($result['amount_minor'] !== MonriGateway::minor($intent->amount) || $result['currency'] !== $intent->currency) {
                $intent->forceFill(['status' => 'failed', 'provider_reference' => $result['reference'], 'completed_at' => now()])->save();
                DB::table('access_audit_logs')->insert([
                    'acting_organization_id' => $organizationId, 'action' => 'payment.amount_mismatch', 'resource_type' => 'payment_intent',
                    'resource_id' => $intent->id, 'result' => 'denied',
                ]);

                return 'mismatch';
            }

            $payment = Payment::create([
                'organization_id' => $organizationId, 'invoice_id' => $intent->invoice_id, 'payment_status' => PaymentStatus::Paid->value,
                'amount' => $intent->amount, 'paid_on' => now(), 'reference' => $intent->provider.':'.$result['reference'],
            ]);
            $intent->forceFill(['status' => 'paid', 'provider_reference' => $result['reference'], 'payment_id' => $payment->id, 'completed_at' => now()])->save();

            $invoice = Invoice::query()->where('organization_id', $organizationId)->lockForUpdate()->find($intent->invoice_id);
            $paid = Payment::query()->where('organization_id', $organizationId)->where('invoice_id', $intent->invoice_id)->where('payment_status', 'paid')->sum('amount');
            if ($invoice !== null && bccomp(InstallmentPlanService::money($paid), InstallmentPlanService::money($invoice->amount), 2) >= 0) {
                $invoice->forceFill(['invoice_status' => 'paid'])->save();
            }

            return 'paid';
        });
    }
}
