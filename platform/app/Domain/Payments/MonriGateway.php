<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\PaymentIntent;

/**
 * Monri WebPay (redirect forma). Potpisi:
 *  - forma: digest = SHA512(merchant_key + order_number + amount_minor + currency);
 *  - callback: zaglavlje `Authorization: WP3-callback {timestamp} {digest}`, digest = SHA512(merchant_key + timestamp + body).
 * NEPOTVRDJENO: oblik potpisa i polja su napisani prema dokumentaciji kako je poznata; prije ukljucivanja treba provjeriti
 * protiv Monri sandboxa i vlastitog merchant ugovora (Z7). Bez kredencijala i zastavice gateway se ne moze koristiti.
 */
final class MonriGateway implements PaymentGateway
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'monri';
    }

    public function isUsable(): bool
    {
        return ($this->config['enabled'] ?? false) === true
            && is_string($this->config['authenticity_token'] ?? null) && trim($this->config['authenticity_token']) !== ''
            && is_string($this->config['merchant_key'] ?? null) && trim($this->config['merchant_key']) !== ''
            && is_string($this->config['base_url'] ?? null) && trim($this->config['base_url']) !== '';
    }

    public function checkout(PaymentIntent $intent, array $buyer): array
    {
        if (! $this->isUsable()) {
            throw new PaymentsDisabled('Monri is disabled or not configured.');
        }
        $minor = self::minor($intent->amount);

        return [
            'action' => rtrim((string) $this->config['base_url'], '/').'/v2/form',
            'fields' => [
                'authenticity_token' => (string) $this->config['authenticity_token'],
                'digest' => hash('sha512', $this->config['merchant_key'].$intent->order_number.$minor.$intent->currency),
                'order_number' => $intent->order_number,
                'amount' => (string) $minor,
                'currency' => $intent->currency,
                'transaction_type' => 'purchase',
                'ch_full_name' => mb_substr($buyer['name'], 0, 30),
                'ch_email' => (string) ($buyer['email'] ?? ''),
                'language' => $buyer['locale'],
                'order_info' => mb_substr('Uplata '.$intent->order_number, 0, 100),
                'success_url_override' => $buyer['success_url'],
                'cancel_url_override' => $buyer['cancel_url'],
                'callback_url_override' => $buyer['callback_url'],
            ],
        ];
    }

    public function parseCallback(string $body, ?string $authorization): array
    {
        if (! $this->isUsable()) {
            throw new PaymentsDisabled('Monri is disabled or not configured.');
        }
        if ($authorization === null || ! preg_match('/^WP3-callback (\d{9,13}) ([a-f0-9]{128})$/i', $authorization, $m)) {
            throw new InvalidCallback('Malformed authorization header.');
        }
        [, $timestamp, $digest] = $m;
        $expected = hash('sha512', $this->config['merchant_key'].$timestamp.$body);
        if (! hash_equals($expected, strtolower($digest))) {
            throw new InvalidCallback('Bad signature.');
        }
        $seconds = strlen($timestamp) > 10 ? intdiv((int) $timestamp, 1000) : (int) $timestamp;
        if (abs(time() - $seconds) > (int) ($this->config['callback_tolerance_seconds'] ?? 600)) {
            throw new InvalidCallback('Stale callback.');
        }

        $data = json_decode($body, true);
        if (! is_array($data) || ! is_string($data['order_number'] ?? null) || ! isset($data['amount']) || ! is_string($data['currency'] ?? null)) {
            throw new InvalidCallback('Malformed body.');
        }

        return [
            'order_number' => $data['order_number'],
            'status' => ($data['status'] ?? '') === 'approved' ? 'approved' : 'declined',
            'amount_minor' => (int) $data['amount'],
            'currency' => strtoupper($data['currency']),
            'reference' => (string) ($data['id'] ?? $data['approval_code'] ?? $data['order_number']),
        ];
    }

    /** @param numeric-string|float|string $amount */
    public static function minor(mixed $amount): int
    {
        return (int) bcmul(number_format((float) $amount, 2, '.', ''), '100', 0);
    }
}
