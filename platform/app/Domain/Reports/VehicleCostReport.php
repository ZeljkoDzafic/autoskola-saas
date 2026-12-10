<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Trosak servisa i goriva po vozilu i valuti u razdoblju; km = razlika kilometraze u zapisima (ako ih ima). */
final class VehicleCostReport
{
    /** @return list<array{vehicle_id: string, plate: string, currency: string, service: string, fuel: string, total: string, liters: string, km: int|null, cost_per_km: string|null}> */
    public function build(string $organizationId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $service = DB::table('vehicle_service_records')->where('organization_id', $organizationId)
            ->whereBetween('serviced_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('vehicle_id, currency, sum(cost) as cost, 0 as liters, min(odometer_km) as km_min, max(odometer_km) as km_max')->groupBy('vehicle_id', 'currency')->get();
        $fuel = DB::table('vehicle_fuel_records')->where('organization_id', $organizationId)
            ->whereBetween('filled_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('vehicle_id, currency, sum(cost) as cost, sum(liters) as liters, min(odometer_km) as km_min, max(odometer_km) as km_max')->groupBy('vehicle_id', 'currency')->get();

        $rows = [];
        foreach ([['service', $service], ['fuel', $fuel]] as [$kind, $set]) {
            foreach ($set as $r) {
                $key = $r->vehicle_id.'|'.$r->currency;
                $rows[$key] ??= ['vehicle_id' => $r->vehicle_id, 'currency' => $r->currency, 'service' => '0', 'fuel' => '0', 'liters' => '0', 'km_min' => null, 'km_max' => null];
                $rows[$key][$kind] = (string) $r->cost;
                $rows[$key]['liters'] = bcadd($rows[$key]['liters'], (string) $r->liters, 2);
                foreach ([$r->km_min, $r->km_max] as $km) {
                    if ($km !== null) {
                        $rows[$key]['km_min'] = min($rows[$key]['km_min'] ?? PHP_INT_MAX, (int) $km);
                        $rows[$key]['km_max'] = max($rows[$key]['km_max'] ?? 0, (int) $km);
                    }
                }
            }
        }

        $plates = DB::table('vehicles')->where('organization_id', $organizationId)->whereIn('id', array_column($rows, 'vehicle_id'))->pluck('license_plate', 'id');
        $out = [];
        foreach ($rows as $r) {
            $total = bcadd($r['service'], $r['fuel'], 2);
            $km = $r['km_min'] !== null && $r['km_max'] > $r['km_min'] ? $r['km_max'] - $r['km_min'] : null;
            $out[] = [
                'vehicle_id' => $r['vehicle_id'], 'plate' => (string) ($plates[$r['vehicle_id']] ?? ''), 'currency' => $r['currency'],
                'service' => number_format((float) $r['service'], 2, '.', ''), 'fuel' => number_format((float) $r['fuel'], 2, '.', ''), 'total' => $total,
                'liters' => $r['liters'], 'km' => $km, 'cost_per_km' => $km === null ? null : bcdiv($total, (string) $km, 4),
            ];
        }
        usort($out, fn (array $a, array $b): int => [$a['plate'], $a['currency']] <=> [$b['plate'], $b['currency']]);

        return $out;
    }
}
