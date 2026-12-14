<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway\Drivers;

use App\Domain\Payments\Gateway\CheckoutContext;
use App\Domain\Payments\Gateway\CheckoutSession;
use App\Domain\Payments\Gateway\PaymentGateway;
use App\Domain\Payments\Gateway\PaymentGatewayException;
use App\Domain\Payments\Gateway\RefundResult;
use App\Domain\Payments\Gateway\WebhookEvent;
use App\Models\SubscriptionPayment;
use App\Support\Cast;

/**
 * Rucno placanje: nalog za uplatu (kljucevi instrukcija su prevodni kljucevi `subscription.instr.*`) (primalac iz LEGAL_COMPANY_* (config payments.company), racun iz PAYMENTS_MANUAL_*), poziv na broj = reference_number,
 * rok placanja. Nema webhooka ni kartice: pretplata se aktivira tek kad platform admin rucno potvrdi uplatu
 * (SubscriptionPaymentService::confirmManually). Format poziva na broj prema modelu banke nije propisan ovdje
 * ([PROVJERA] sa bankom/racunovodstvom) - koristi se nasa numericka referenca.
 */
final class ManualGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'manual';
    }

    public function isActive(): bool
    {
        return $this->filled(config('payments.manual.bank_account'))
            && $this->filled(config('payments.company.legal_name'))
            && $this->filled(config('payments.company.address'));
    }

    public function supports(string $feature): bool
    {
        return $feature === self::FEATURE_MANUAL_CONFIRMATION || $feature === self::FEATURE_STATUS;
    }

    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        if (! $this->isActive()) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        $instructions = [
            'recipient' => Cast::str(config('payments.company.legal_name')),
            'recipient_address' => Cast::str(config('payments.company.address')),
        ];
        if ($this->filled(config('payments.company.tax_id'))) {
            $instructions['tax_id'] = Cast::str(config('payments.company.tax_id'));
        }
        if ($this->filled(config('payments.manual.bank_name'))) {
            $instructions['bank'] = Cast::str(config('payments.manual.bank_name'));
        }
        $instructions['account'] = Cast::str(config('payments.manual.bank_account'));
        $instructions['amount'] = number_format($payment->amount_minor / 100, 2, ',', '.').' '.trim($payment->currency);
        $instructions['reference'] = $payment->reference_number;
        $instructions['purpose'] = $context->description;
        if ($payment->due_on !== null) {
            $instructions['due'] = $payment->due_on->format('d.m.Y');
        }

        return new CheckoutSession(CheckoutSession::INSTRUCTIONS, instructions: $instructions);
    }

    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
    }

    public function refund(SubscriptionPayment $payment, int $amountMinor, string $idempotencyKey): RefundResult
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
    }

    public function status(SubscriptionPayment $payment): string
    {
        return $payment->status === SubscriptionPayment::PAID ? 'paid' : ($payment->status === SubscriptionPayment::PENDING ? 'pending' : $payment->status);
    }

    private function filled(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && ! str_starts_with(trim($value), '[');
    }
}
