<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Domain\Reports\VehicleCostReport;
use App\Models\Vehicle;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportVehicleCosts
{
    public function __invoke(Request $request, VehicleCostReport $report): StreamedResponse
    {
        Gate::authorize('viewAny', Vehicle::class);
        $data = $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $orgId = app(TenantContext::class)->id();
        $rows = $report->build($orgId, CarbonImmutable::createFromFormat('!Y-m-d', $data['from']), CarbonImmutable::createFromFormat('!Y-m-d', $data['to']));

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $request->user()->id, 'acting_organization_id' => $orgId, 'action' => 'reports.vehicle_costs_exported',
            'resource_type' => 'report', 'context' => json_encode($data + ['rows' => count($rows)], JSON_THROW_ON_ERROR),
        ]);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('practice.fields.license_plate'), __('fleet.currency'), __('fleet.service.nav'), __('fleet.fuel.nav'), __('fleet.total'), __('fleet.liters'), 'km', __('fleet.cost_per_km')], escape: '');
            foreach ($rows as $r) {
                $plate = preg_match('/^[\s\x00]*[=+@-]/u', $r['plate']) === 1 ? "'".$r['plate'] : $r['plate'];
                fputcsv($out, [$plate, $r['currency'], $r['service'], $r['fuel'], $r['total'], $r['liters'], $r['km'] ?? '', $r['cost_per_km'] ?? ''], escape: '');
            }
            fclose($out);
        }, "vehicle-costs-{$data['from']}-{$data['to']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
