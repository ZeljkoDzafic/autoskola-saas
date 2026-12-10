<?php

declare(strict_types=1);

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\VehicleAlerts;
use App\Domain\Reports\VehicleCostReport;
use App\Models\Vehicle;
use App\Models\VehicleFuelRecord;
use App\Models\VehicleServiceRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class FleetTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::parse('2027-03-01');
    }

    /** @return list<string> */
    private function types(Vehicle $vehicle): array
    {
        return array_column(VehicleAlerts::for($vehicle, $this->today()), 'type');
    }

    public function test_date_alerts_start_thirty_days_before_and_mark_expired(): void
    {
        $this->school();
        $vehicle = $this->vehicle('B', 'A-1', '2027-03-31');
        $vehicle->forceFill(['inspection_expiry' => '2027-04-01', 'insurance_expiry' => '2027-02-28'])->save();

        $alerts = array_column(VehicleAlerts::for($vehicle->fresh(), $this->today()), 'level', 'type');

        $this->assertSame(['registration' => 'soon', 'insurance' => 'expired'], $alerts, 'registration 30 days -> soon; inspection 31 days -> none');
    }

    public function test_service_alerts_by_date_interval_days_and_km(): void
    {
        $this->school();
        $vehicle = $this->vehicle();
        $this->assertSame([], $this->types($vehicle));

        $vehicle->forceFill(['next_service_date' => '2027-03-20'])->save();
        $this->assertSame(['service_date'], $this->types($vehicle->fresh()));

        $vehicle->forceFill(['next_service_date' => null, 'last_service_date' => '2026-09-05', 'service_interval_days' => 180])->save();
        $this->assertSame(['service_date'], $this->types($vehicle->fresh()), '2026-09-05 + 180 d = 2027-03-04');

        $vehicle->forceFill(['last_service_date' => '2027-01-01', 'service_interval_days' => null, 'last_service_km' => 10000, 'service_interval_km' => 15000, 'odometer_km' => 24400])->save();
        $this->assertSame([], $this->types($vehicle->fresh()), '600 km before the threshold');
        $vehicle->forceFill(['odometer_km' => 24600])->save();
        $this->assertSame(['service_km'], $this->types($vehicle->fresh()));
        $vehicle->forceFill(['odometer_km' => 25001])->save();
        $this->assertSame('expired', VehicleAlerts::for($vehicle->fresh(), $this->today())[0]['level']);
    }

    public function test_service_and_fuel_records_update_the_vehicle_state(): void
    {
        $this->school();
        $vehicle = $this->vehicle();

        VehicleServiceRecord::create(['organization_id' => $this->org->id, 'vehicle_id' => $vehicle->id, 'serviced_on' => '2027-02-01', 'odometer_km' => 30000, 'description' => 'Veliki servis', 'cost' => 250, 'currency' => 'BAM']);
        VehicleFuelRecord::create(['organization_id' => $this->org->id, 'vehicle_id' => $vehicle->id, 'filled_on' => '2027-02-10', 'liters' => 40, 'cost' => 80, 'currency' => 'BAM', 'odometer_km' => 30400]);
        VehicleServiceRecord::create(['organization_id' => $this->org->id, 'vehicle_id' => $vehicle->id, 'serviced_on' => '2026-12-01', 'odometer_km' => 20000, 'cost' => 10, 'currency' => 'BAM']);

        $fresh = $vehicle->fresh();
        $this->assertSame('2027-02-01', $fresh->last_service_date->toDateString(), 'older record does not overwrite the newest service');
        $this->assertSame([30000, 30400], [$fresh->last_service_km, $fresh->odometer_km]);
    }

    public function test_cost_report_per_vehicle_and_currency_with_cost_per_km(): void
    {
        $this->school();
        $a = $this->vehicle('B', 'AAA');
        $b = $this->vehicle('B', 'BBB');
        $row = fn (string $model, array $extra) => $model::create(array_merge(['organization_id' => $this->org->id, 'cost' => 0, 'currency' => 'BAM'], $extra));
        $row(VehicleServiceRecord::class, ['vehicle_id' => $a->id, 'serviced_on' => '2027-02-01', 'odometer_km' => 1000, 'cost' => 100]);
        $row(VehicleFuelRecord::class, ['vehicle_id' => $a->id, 'filled_on' => '2027-02-05', 'liters' => 30, 'cost' => 60, 'odometer_km' => 1300]);
        $row(VehicleFuelRecord::class, ['vehicle_id' => $a->id, 'filled_on' => '2027-02-20', 'liters' => 20, 'cost' => 40, 'odometer_km' => 1700]);
        $row(VehicleFuelRecord::class, ['vehicle_id' => $b->id, 'filled_on' => '2027-02-06', 'liters' => 10, 'cost' => 25, 'currency' => 'EUR']);
        $row(VehicleFuelRecord::class, ['vehicle_id' => $a->id, 'filled_on' => '2026-01-01', 'liters' => 99, 'cost' => 999]);

        $rows = (new VehicleCostReport)->build($this->org->id, CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-12-31'));

        $this->assertCount(2, $rows);
        $this->assertSame(['AAA', 'BAM', '100.00', '100.00', '200.00', '50.00', 700, '0.2857'], [$rows[0]['plate'], $rows[0]['currency'], $rows[0]['service'], $rows[0]['fuel'], $rows[0]['total'], $rows[0]['liters'], $rows[0]['km'], $rows[0]['cost_per_km']]);
        $this->assertSame(['BBB', 'EUR', '25.00', null], [$rows[1]['plate'], $rows[1]['currency'], $rows[1]['total'], $rows[1]['km']]);
    }

    public function test_alert_notification_mails_admins_once_per_reference(): void
    {
        $this->school();
        $admin = $this->staff();
        $vehicle = $this->vehicle('B', 'NOT-1', CarbonImmutable::today()->addDays(5)->toDateString());
        Mail::fake();
        config(['training.vehicle_alerts' => true, 'mail.default' => 'smtp']);

        $this->artisan('vehicles:notify-alerts')->assertSuccessful();
        $this->artisan('vehicles:notify-alerts')->assertSuccessful();

        $this->assertSame(1, DB::table('vehicle_alert_notifications')->where('vehicle_id', $vehicle->id)->count());
        $this->assertNotNull($admin->id);
    }

    public function test_alert_notification_is_disabled_by_default(): void
    {
        $this->school();
        $this->vehicle('B', 'NOT-2', CarbonImmutable::today()->addDays(5)->toDateString());

        $this->artisan('vehicles:notify-alerts')->expectsOutputToContain('disabled')->assertSuccessful();
        $this->assertSame(0, DB::table('vehicle_alert_notifications')->count());
    }

    public function test_records_are_tenant_isolated_by_rls(): void
    {
        $this->school();
        $vehicle = $this->vehicle();
        VehicleFuelRecord::create(['organization_id' => $this->org->id, 'vehicle_id' => $vehicle->id, 'filled_on' => '2027-02-10', 'liters' => 40, 'cost' => 80, 'currency' => 'BAM']);
        $first = $this->org;
        $this->school();
        $other = $this->org;

        $seen = function (string $organizationId) {
            DB::unprepared("DO \$\$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rls_probe') THEN CREATE ROLE rls_probe NOLOGIN; END IF; END \$\$");
            DB::unprepared('GRANT USAGE ON SCHEMA public TO rls_probe; GRANT SELECT ON ALL TABLES IN SCHEMA public TO rls_probe; SET ROLE rls_probe');
            try {
                $this->selectOrganization($organizationId);

                return DB::table('vehicle_fuel_records')->count();
            } finally {
                DB::unprepared('RESET ROLE');
            }
        };

        $this->assertSame([1, 0], [$seen($first->id), $seen($other->id)]);
    }
}
