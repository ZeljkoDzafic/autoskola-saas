<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway;

/**
 * Bira driver iz config('payments.driver'). FAIL-CLOSED: nepoznat driver ili driver koji nije aktivan (nema kljuceva /
 * podataka primaoca) vraca null - pozivalac ne smije nista aktivirati. Zadano je `manual`.
 */
final class PaymentGatewayManager
{
    /** @param iterable<PaymentGateway> $gateways */
    public function __construct(private readonly iterable $gateways) {}

    public function configuredDriver(): string
    {
        $driver = config('payments.driver', 'manual');

        return is_string($driver) && $driver !== '' ? strtolower(trim($driver)) : 'manual';
    }

    /** Aktivan gateway za novi checkout, ili null. */
    public function active(): ?PaymentGateway
    {
        return $this->forDriver($this->configuredDriver());
    }

    /** Gateway po kodu samo ako je to konfigurisani driver I aktivan (webhook neaktivnog drivera se ignorise). */
    public function forDriver(string $driver): ?PaymentGateway
    {
        if ($driver !== $this->configuredDriver()) {
            return null;
        }

        foreach ($this->gateways as $gateway) {
            if ($gateway->driver() === $driver) {
                return $gateway->isActive() ? $gateway : null;
            }
        }

        return null;
    }

    /** Gateway po kodu bez provjere aktivnosti (samo za citanje/prikaz; nikad za aktivaciju). */
    public function lookup(string $driver): ?PaymentGateway
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->driver() === $driver) {
                return $gateway;
            }
        }

        return null;
    }
}
