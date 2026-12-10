<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\PaymentIntent;

interface PaymentGateway
{
    public function name(): string;

    /** Ukljuceno zastavicom I sa kredencijalima; inace se nikad ne koristi. */
    public function isUsable(): bool;

    /**
     * Podaci za preusmjerenje na stranicu za placanje (POST forma).
     *
     * @param  array{name: string, email: string|null, locale: string, success_url: string, cancel_url: string, callback_url: string}  $buyer
     * @return array{action: string, fields: array<string, string>}
     */
    public function checkout(PaymentIntent $intent, array $buyer): array;

    /**
     * Provjerava potpis i parsira callback. Baca InvalidCallback ako potpis ne vrijedi.
     *
     * @return array{order_number: string, status: 'approved'|'declined', amount_minor: int, currency: string, reference: string}
     */
    public function parseCallback(string $body, ?string $authorization): array;
}
