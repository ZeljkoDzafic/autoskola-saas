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

/** Fail-closed zamjena kad je PAYMENTS_DRIVER nepoznat: nikad aktivan, svaka operacija baca UNAVAILABLE. */
final class DisabledGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'disabled';
    }

    public function isActive(): bool
    {
        return false;
    }

    public function supports(string $feature): bool
    {
        return false;
    }

    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
    }

    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
    }

    public function refund(SubscriptionPayment $payment, int $amountMinor, string $idempotencyKey): RefundResult
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
    }

    public function status(SubscriptionPayment $payment): string
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
    }
}
