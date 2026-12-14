<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Domain\Billing\Fiscalization\Ofs\FiscalOutboxService;
use App\Domain\Billing\Fiscalization\Ofs\FiscalRouting;
use App\Enums\PaymentStatus;
use App\Models\FiscalReceipt;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentIntent;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Povrat cijele online uplate (T-27). Samo uplate nastale preko namjere placanja; fiskalizovan racun se ne vraca ovdje (traba storno).
 * Povrat se prvo upisuje kao `pending` (jedan aktivan po uplati), pa tek onda zove gateway; neuspjeh ostaje u istoriji i uplata ostaje placena.
 */
final class RefundService
{
    public function __construct(private readonly RefundGateway $gateway, private readonly AuditLogger $audit) {}

    public function gateway(): RefundGateway
    {
        return $this->gateway;
    }

    public function canRefund(Payment $payment): bool
    {
        return $this->gateway->isUsable() && $this->reason($payment) === null;
    }

    /** @return string|null razlog zasto povrat nije moguc, ili null */
    public function reason(Payment $payment): ?string
    {
        if ($payment->payment_status !== PaymentStatus::Paid) {
            return 'not_paid';
        }
        $intent = PaymentIntent::query()->where('organization_id', $payment->organization_id)->where('payment_id', $payment->id)->first();
        if ($intent === null || $intent->provider !== $this->gateway->name()) {
            return 'not_online';
        }
        if (Invoice::query()->where('organization_id', $payment->organization_id)->whereKey($payment->invoice_id)->whereNotNull('fiscal_receipt_number')->exists()) {
            // Racun fiskalizovan preko OFS-a moze se refundirati samo CIJELI (fiskalna refundacija se poziva na broj fiskalnog racuna, djelimicna nije podrzana);
            // sve ostalo fiskalizovano ostaje blokirano kao i do sada.
            return $this->ofsFullRefundAllowed($payment, $intent) ? null : 'fiscalized';
        }
        if (PaymentRefund::query()->where('organization_id', $payment->organization_id)->where('payment_id', $payment->id)->whereIn('status', ['pending', 'succeeded'])->exists()) {
            return 'already';
        }

        return null;
    }

    /** Racun ima OFS fiskalni racun (prodaja) i povrat pokriva cijeli iznos racuna. */
    private function ofsFullRefundAllowed(Payment $payment, PaymentIntent $intent): bool
    {
        $invoice = Invoice::query()->where('organization_id', $payment->organization_id)->whereKey($payment->invoice_id)->first();

        return $invoice instanceof Invoice
            && FiscalReceipt::query()->where('organization_id', $payment->organization_id)->where('invoice_id', $invoice->id)->where('kind', 'sale')->exists()
            && bccomp(number_format((float) $intent->amount, 2, '.', ''), number_format((float) $invoice->amount, 2, '.', ''), 2) === 0;
    }

    /**
     * @throws PaymentRejected neispunjen uslov (razlog u ->reason)
     * @throws RefundFailedException gateway nije izvrsio povrat
     */
    public function refund(Payment $payment, User $actor, ?string $reason = null): PaymentRefund
    {
        Gate::forUser($actor)->authorize('update', $payment);
        if (! $this->gateway->isUsable()) {
            throw new PaymentRejected('gateway_unavailable');
        }

        $refund = DB::transaction(function () use ($payment, $actor, $reason): PaymentRefund {
            $locked = Payment::query()->where('organization_id', $payment->organization_id)->lockForUpdate()->findOrFail($payment->id);
            if (($why = $this->reason($locked)) !== null) {
                throw new PaymentRejected($why);
            }
            $intent = PaymentIntent::query()->where('organization_id', $payment->organization_id)->where('payment_id', $payment->id)->firstOrFail();

            return PaymentRefund::create([
                'organization_id' => $payment->organization_id, 'payment_id' => $payment->id, 'payment_intent_id' => $intent->id,
                'provider' => $this->gateway->name(), 'amount' => $intent->amount, 'currency' => $intent->currency, 'status' => 'pending',
                'reason' => $reason !== null ? mb_substr($reason, 0, 200) : null, 'requested_by' => $actor->id,
            ]);
        });

        $intent = PaymentIntent::query()->where('organization_id', $payment->organization_id)->findOrFail($refund->payment_intent_id);
        try {
            $reference = $this->gateway->refund($intent, (string) $refund->amount, $refund->currency, $refund->id);
        } catch (RefundFailedException $e) {
            $refund->forceFill(['status' => 'failed', 'failure_reason' => $e->reason, 'completed_at' => now()])->save();
            $this->record('payment.refund_failed', $refund, $actor, ['reason' => $e->reason], 'denied');

            throw $e;
        }

        DB::transaction(function () use ($refund, $reference, $payment, $actor): void {
            $refund->forceFill(['status' => 'succeeded', 'provider_reference' => $reference, 'completed_at' => now()])->save();
            Payment::query()->where('organization_id', $payment->organization_id)->whereKey($payment->id)->update(['payment_status' => PaymentStatus::Refunded->value]);
            $invoice = Invoice::query()->where('organization_id', $payment->organization_id)->lockForUpdate()->find($payment->invoice_id);
            if ($invoice !== null && $invoice->invoice_status->value === 'paid') {
                $paid = Payment::query()->where('organization_id', $payment->organization_id)->where('invoice_id', $invoice->id)->where('payment_status', 'paid')->sum('amount');
                if (bccomp(number_format((float) $paid, 2, '.', ''), number_format((float) $invoice->amount, 2, '.', ''), 2) < 0) {
                    $invoice->forceFill(['invoice_status' => 'issued'])->save();
                }
            }
            $this->record('payment.refunded', $refund, $actor, ['amount' => (string) $refund->amount, 'currency' => $refund->currency], 'ok');

            // OFS: povrat novca racuna koji je fiskalizovan trazi i fiskalnu refundaciju (poziv na broj FISKALNOG racuna); red outbox-a u istoj transakciji.
            if ($invoice !== null && FiscalReceipt::query()->where('organization_id', $payment->organization_id)->where('invoice_id', $invoice->id)->where('kind', 'sale')->exists()) {
                $setting = app(FiscalRouting::class)->settingFor($invoice);

                if ($setting !== null) {
                    $outbox = app(FiscalOutboxService::class);
                    $outbox->dispatch($outbox->enqueueRefund($invoice, $setting));
                }
            }
        });

        return $refund->refresh();
    }

    /** @param array<string, mixed> $context */
    private function record(string $action, PaymentRefund $refund, User $actor, array $context, string $result): void
    {
        $this->audit->record(new AuditEvent(
            action: $action, resourceType: 'payment', resourceId: $refund->payment_id, result: $result,
            context: ['refund_id' => $refund->id, 'provider' => $refund->provider] + $context, actorUserId: $actor->id, actingOrganizationId: $refund->organization_id,
        ));
        $this->audit->flush();
    }
}
