<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway;

use RuntimeException;

/**
 * Greska sloja naplate. Poruka je interna/generican kod - korisniku se nikad ne prikazuje sirov odgovor provajdera.
 */
final class PaymentGatewayException extends RuntimeException
{
    public const UNAVAILABLE = 'unavailable';

    public const UNSUPPORTED = 'unsupported';

    public const INVALID_SIGNATURE = 'invalid_signature';

    public const PROVIDER_ERROR = 'provider_error';

    public const NOT_CONFIGURED_PRICE = 'price_not_configured';

    private function __construct(public readonly string $reason)
    {
        parent::__construct('Payment gateway error: '.$reason);
    }

    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
