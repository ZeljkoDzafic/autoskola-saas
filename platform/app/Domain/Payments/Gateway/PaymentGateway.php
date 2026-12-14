<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway;

use App\Models\SubscriptionPayment;

/**
 * Jedinstvena granica prema nacinu naplate PRETPLATE platforme (manual | monri | stripe). Implementacije su u
 * App\Domain\Payments\Gateway\Drivers; izbor ide iskljucivo kroz PaymentGatewayManager (config/payments.php).
 * Gateway nikad ne mijenja stanje pretplate - samo prevodi: nalog -> checkout, potpisan webhook -> WebhookEvent.
 * Odluku o aktivaciji donosi App\Domain\Payments\SubscriptionPayments.
 */
interface PaymentGateway
{
    public const FEATURE_CARD = 'card';

    public const FEATURE_WEBHOOK = 'webhook';

    public const FEATURE_REFUND = 'refund';

    public const FEATURE_STATUS = 'status';

    public const FEATURE_MANUAL_CONFIRMATION = 'manual_confirmation';

    public function driver(): string;

    /** Driver je podesen i smije se koristiti (kljucevi/podaci primaoca prisutni). Inace fail-closed. */
    public function isActive(): bool;

    public function supports(string $feature): bool;

    /** @throws PaymentGatewayException (unavailable) kad driver nije aktivan */
    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession;

    /**
     * Provjerava potpis nad SIROVIM tijelom i vraca parsiran dogadjaj; null za dogadjaj koji nas ne zanima.
     *
     * @param  array<string, string>  $headers  nazivi headera malim slovima
     *
     * @throws PaymentGatewayException (invalid_signature | unsupported | unavailable)
     */
    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent;

    /** @throws PaymentGatewayException (unsupported | unavailable | provider_error) */
    public function refund(SubscriptionPayment $payment, int $amountMinor, string $idempotencyKey): RefundResult;

    /**
     * Stanje uplate kod provajdera: pending|paid|failed|cancelled.
     *
     * @throws PaymentGatewayException
     */
    public function status(SubscriptionPayment $payment): string;
}
