<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway\Drivers;

use App\Domain\Payments\Gateway\CheckoutContext;
use App\Domain\Payments\Gateway\CheckoutSession;
use App\Domain\Payments\Gateway\PaymentGateway;
use App\Domain\Payments\Gateway\PaymentGatewayException;
use App\Domain\Payments\Gateway\RefundResult;
use App\Domain\Payments\Gateway\WebhookEvent;
use App\Domain\Payments\InvalidCallback;
use App\Domain\Payments\MonriGateway as MonriWebPay;
use App\Domain\Payments\PaymentsDisabled;
use App\Models\PaymentIntent;
use App\Models\SubscriptionPayment;

/**
 * Monri driver iza zajednickog interfejsa. NE duplicira kriptografiju: forma (digest) i provjera potpisa callbacka su
 * postojeci App\Domain\Payments\MonriGateway (isti kod koji koristi online placanje racuna polaznika), pozvan bez izmjena.
 * NEPOTVRDJENO [PROVJERA]: oblik potpisa/polja nije provjeren naspram Monri sandboxa (vidi komentar u MonriWebPay).
 * Aktivan samo uz MONRI_ENABLED + kljuceve I PAYMENTS_DRIVER=monri. Povrat i upit statusa nisu implementirani (UNSUPPORTED).
 */
final class MonriGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'monri';
    }

    public function isActive(): bool
    {
        return $this->webPay()->isUsable();
    }

    public function supports(string $feature): bool
    {
        return in_array($feature, [self::FEATURE_CARD, self::FEATURE_WEBHOOK], true);
    }

    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        if (! $this->isActive()) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        // Nesacuvan PaymentIntent samo kao nosac polja (order_number, amount, currency) za postojeci checkout().
        $carrier = new PaymentIntent([
            'order_number' => $payment->reference_number,
            'amount' => number_format($payment->amount_minor / 100, 2, '.', ''),
            'currency' => trim($payment->currency),
        ]);

        $checkout = $this->webPay()->checkout($carrier, [
            'name' => $context->customerName, 'email' => $context->customerEmail, 'locale' => $context->locale,
            'success_url' => $context->successUrl, 'cancel_url' => $context->cancelUrl, 'callback_url' => $context->callbackUrl,
        ]);

        return new CheckoutSession(CheckoutSession::FORM, $checkout['action'], $checkout['fields']);
    }

    public function handleWebhook(string $rawBody, array $headers): WebhookEvent
    {
        try {
            $result = $this->webPay()->parseCallback($rawBody, $headers['authorization'] ?? null);
        } catch (PaymentsDisabled) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        } catch (InvalidCallback) {
            throw PaymentGatewayException::because(PaymentGatewayException::INVALID_SIGNATURE);
        }

        return new WebhookEvent(
            $result['reference'],
            $result['status'] === 'approved' ? WebhookEvent::SUCCEEDED : WebhookEvent::FAILED,
            $result['order_number'],
            $result['amount_minor'],
            $result['currency'],
            $result['reference'],
        );
    }

    public function refund(SubscriptionPayment $payment, int $amountMinor, string $idempotencyKey): RefundResult
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
    }

    public function status(SubscriptionPayment $payment): string
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
    }

    private function webPay(): MonriWebPay
    {
        /** @var array<string, mixed> $config */
        $config = (array) config('payments.monri', []);

        return new MonriWebPay($config);
    }
}
