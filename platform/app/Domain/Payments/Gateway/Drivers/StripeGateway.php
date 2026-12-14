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
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Stripe Checkout (mode=payment) preko HTTP API-ja (bez stripe-php paketa). Iznos/valuta dolaze iz internog naloga
 * (price_data), pa nisu potrebni Stripe Price ID-evi. Po dokumentaciji https://docs.stripe.com:
 *  - POST /v1/checkout/sessions (form-encoded; mode, line_items[0][price_data][...], success_url, cancel_url,
 *    client_reference_id, metadata) -> {id, url};
 *  - webhook `Stripe-Signature: t=<ts>,v1=<hex>`, v1 = HMAC-SHA256(webhook_secret, "<ts>.<tijelo>"), tolerancija vremena;
 *  - checkout.session.completed sa payment_status=paid (i async_payment_succeeded) = uplata; async_payment_failed = neuspjeh;
 *    checkout.session.expired se ignorise (nalog ostaje otvoren, novi checkout pravi novu sesiju);
 *  - POST /v1/refunds (payment_intent, amount) uz zaglavlje Idempotency-Key; GET /v1/checkout/sessions/{id} za status.
 * [PROVJERA] Nije provjereno naspram zivog naloga: tacna imena polja i verzija API-ja se potvrdjuju u Stripe sandboxu
 * prije ukljucivanja. ISKLJUCEN dok nema STRIPE_SECRET_KEY i STRIPE_WEBHOOK_SECRET. Kljucevi se nikad ne loguju.
 */
final class StripeGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'stripe';
    }

    public function isActive(): bool
    {
        return $this->filled('payments.stripe.secret_key') && $this->filled('payments.stripe.webhook_secret');
    }

    public function supports(string $feature): bool
    {
        return in_array($feature, [self::FEATURE_CARD, self::FEATURE_WEBHOOK, self::FEATURE_REFUND, self::FEATURE_STATUS], true);
    }

    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        $this->assertActive();

        $body = [
            'mode' => 'payment',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower(trim($payment->currency)),
                    'unit_amount' => $payment->amount_minor,
                    'product_data' => ['name' => mb_substr($context->description, 0, 250)],
                ],
            ]],
            'success_url' => $context->successUrl,
            'cancel_url' => $context->cancelUrl,
            'client_reference_id' => $payment->reference_number,
            'metadata' => ['reference_number' => $payment->reference_number],
        ];
        if ($context->customerEmail !== null) {
            $body['customer_email'] = $context->customerEmail;
        }

        $response = $this->send(fn () => $this->http()->asForm()->post($this->url('/v1/checkout/sessions'), $body));
        $url = $response->json('url');
        $id = $response->json('id');
        if (! $response->successful() || ! is_string($url) || ! is_string($id)) {
            throw PaymentGatewayException::because(PaymentGatewayException::PROVIDER_ERROR);
        }

        return new CheckoutSession(CheckoutSession::REDIRECT, $url, providerReference: $id);
    }

    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        $secret = config('payments.stripe.webhook_secret');
        if (! is_string($secret) || $secret === '') {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', (string) ($headers['stripe-signature'] ?? '')) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $timestamp = ctype_digit($v) ? (int) $v : null;
            } elseif ($k === 'v1') {
                $signatures[] = $v;
            }
        }
        $tolerance = Cast::int(config('payments.stripe.webhook_tolerance_seconds', 300));
        if ($timestamp === null || $signatures === [] || abs(time() - $timestamp) > $tolerance) {
            throw PaymentGatewayException::because(PaymentGatewayException::INVALID_SIGNATURE);
        }
        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        $valid = false;
        foreach ($signatures as $signature) {
            $valid = hash_equals($expected, $signature) || $valid;
        }
        if (! $valid) {
            throw PaymentGatewayException::because(PaymentGatewayException::INVALID_SIGNATURE);
        }

        $event = json_decode($rawBody, true);
        if (! is_array($event) || ! is_string($event['id'] ?? null) || ! is_string($event['type'] ?? null)) {
            return null;
        }
        $data = $event['data'] ?? null;
        $object = is_array($data) && is_array($data['object'] ?? null) ? $data['object'] : [];
        $reference = is_string($object['client_reference_id'] ?? null) ? $object['client_reference_id'] : null;
        if ($reference === null || ! isset($object['amount_total']) || ! is_int($object['amount_total']) || ! is_string($object['currency'] ?? null)) {
            return null;
        }
        $session = is_string($object['id'] ?? null) ? $object['id'] : null;

        $type = match ($event['type']) {
            'checkout.session.completed' => ($object['payment_status'] ?? null) === 'paid' ? WebhookEvent::SUCCEEDED : null,
            'checkout.session.async_payment_succeeded' => WebhookEvent::SUCCEEDED,
            'checkout.session.async_payment_failed' => WebhookEvent::FAILED,
            default => null,
        };
        if ($type === null) {
            return null;
        }

        return new WebhookEvent($event['id'], $type, $reference, $object['amount_total'], strtoupper($object['currency']), $session);
    }

    public function refund(SubscriptionPayment $payment, int $amountMinor, string $idempotencyKey): RefundResult
    {
        $this->assertActive();
        $paymentIntent = $this->sessionField($payment, 'payment_intent');

        $response = $this->send(fn () => $this->http()->withHeaders(['Idempotency-Key' => $idempotencyKey])->asForm()
            ->post($this->url('/v1/refunds'), ['payment_intent' => $paymentIntent, 'amount' => $amountMinor]));
        $id = $response->json('id');
        if (! $response->successful() || ! is_string($id)) {
            throw PaymentGatewayException::because(PaymentGatewayException::PROVIDER_ERROR);
        }

        return new RefundResult($id, $amountMinor);
    }

    public function status(SubscriptionPayment $payment): string
    {
        $this->assertActive();
        $session = $this->fetchSession($payment);

        return match (true) {
            ($session['payment_status'] ?? null) === 'paid' => 'paid',
            ($session['status'] ?? null) === 'expired' => 'cancelled',
            default => 'pending',
        };
    }

    private function sessionField(SubscriptionPayment $payment, string $field): string
    {
        $value = $this->fetchSession($payment)[$field] ?? null;
        if (! is_string($value) || $value === '') {
            throw PaymentGatewayException::because(PaymentGatewayException::PROVIDER_ERROR);
        }

        return $value;
    }

    /** @return array<string, mixed> */
    private function fetchSession(SubscriptionPayment $payment): array
    {
        $reference = $payment->provider_reference;
        if ($reference === null) {
            throw PaymentGatewayException::because(PaymentGatewayException::PROVIDER_ERROR);
        }
        $response = $this->send(fn () => $this->http()->get($this->url('/v1/checkout/sessions/'.rawurlencode($reference))));
        $json = $response->json();
        if (! $response->successful() || ! is_array($json)) {
            throw PaymentGatewayException::because(PaymentGatewayException::PROVIDER_ERROR);
        }

        /** @var array<string, mixed> $json */
        return $json;
    }

    private function assertActive(): void
    {
        if (! $this->isActive()) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }
    }

    private function http(): PendingRequest
    {
        return Http::withToken(Cast::str(config('payments.stripe.secret_key')))->timeout(15);
    }

    private function url(string $path): string
    {
        return rtrim(Cast::str(config('payments.stripe.api_base', 'https://api.stripe.com')), '/').$path;
    }

    /** @param  callable(): Response  $call */
    private function send(callable $call): Response
    {
        try {
            return $call();
        } catch (Throwable) {
            throw PaymentGatewayException::because(PaymentGatewayException::PROVIDER_ERROR);
        }
    }

    private function filled(string $key): bool
    {
        $value = config($key);

        return is_string($value) && trim($value) !== '';
    }
}
