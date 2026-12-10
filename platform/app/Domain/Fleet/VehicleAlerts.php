<?php

declare(strict_types=1);

namespace App\Domain\Fleet;

use App\Models\Vehicle;
use Carbon\CarbonInterface;

/**
 * Upozorenja za vozilo: registracija, tehnicki pregled, osiguranje (30 dana unaprijed ili isteklo),
 * servis po datumu (next_service_date ili zadnji servis + interval dana) i po kilometrima (500 km prije praga).
 * Rezultat je lista ['type', 'level' (expired|soon), 'reference', 'date'|'km'].
 */
final class VehicleAlerts
{
    public const int KM_WARNING = 500;

    /** @return list<array{type: string, level: string, reference: string, date: string|null, km: int|null}> */
    public static function for(Vehicle $vehicle, ?CarbonInterface $today = null): array
    {
        $today = ($today ?? today())->startOfDay();
        $window = $today->copy()->addDays(Vehicle::REGISTRATION_WARNING_DAYS);
        $alerts = [];

        foreach (['registration' => $vehicle->registration_expiry, 'inspection' => $vehicle->inspection_expiry, 'insurance' => $vehicle->insurance_expiry] as $type => $date) {
            if ($date !== null && $date->copy()->startOfDay()->lte($window)) {
                $alerts[] = self::dated($type, $date, $today);
            }
        }

        $due = $vehicle->next_service_date?->copy()->startOfDay();
        if ($vehicle->service_interval_days !== null && $vehicle->last_service_date !== null) {
            $byInterval = $vehicle->last_service_date->copy()->startOfDay()->addDays($vehicle->service_interval_days);
            $due = $due === null || $byInterval->lt($due) ? $byInterval : $due;
        }
        if ($due !== null && $due->lte($window)) {
            $alerts[] = self::dated('service_date', $due, $today);
        }

        if ($vehicle->service_interval_km !== null && $vehicle->odometer_km !== null) {
            $threshold = (int) $vehicle->last_service_km + $vehicle->service_interval_km;
            if ($vehicle->odometer_km >= $threshold - self::KM_WARNING) {
                $alerts[] = ['type' => 'service_km', 'level' => $vehicle->odometer_km >= $threshold ? 'expired' : 'soon', 'reference' => (string) $threshold, 'date' => null, 'km' => $threshold];
            }
        }

        return $alerts;
    }

    /** @return array{type: string, level: string, reference: string, date: string|null, km: int|null} */
    private static function dated(string $type, CarbonInterface $date, CarbonInterface $today): array
    {
        return ['type' => $type, 'level' => $date->copy()->startOfDay()->lt($today) ? 'expired' : 'soon', 'reference' => $date->toDateString(), 'date' => $date->toDateString(), 'km' => null];
    }
}
