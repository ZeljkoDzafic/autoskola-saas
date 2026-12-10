<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Evidencija servisa i goriva po vozilu s troskom, rokovi (tehnicki, osiguranje) i servis po km/datumu.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement('ALTER TABLE vehicles
            ADD COLUMN inspection_expiry date,
            ADD COLUMN insurance_expiry date,
            ADD COLUMN odometer_km integer CHECK (odometer_km >= 0),
            ADD COLUMN last_service_km integer CHECK (last_service_km >= 0),
            ADD COLUMN service_interval_km integer CHECK (service_interval_km > 0),
            ADD COLUMN service_interval_days integer CHECK (service_interval_days > 0)');

        DB::statement('CREATE TABLE vehicle_service_records (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            vehicle_id uuid NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
            serviced_on date NOT NULL,
            odometer_km integer CHECK (odometer_km >= 0),
            description text,
            cost numeric(12,2) NOT NULL DEFAULT 0 CHECK (cost >= 0),
            currency char(3) NOT NULL,
            created_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('CREATE TABLE vehicle_fuel_records (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            vehicle_id uuid NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
            filled_on date NOT NULL,
            liters numeric(8,2) NOT NULL CHECK (liters > 0),
            cost numeric(12,2) NOT NULL DEFAULT 0 CHECK (cost >= 0),
            currency char(3) NOT NULL,
            odometer_km integer CHECK (odometer_km >= 0),
            created_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('CREATE TABLE vehicle_alert_notifications (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            vehicle_id uuid NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
            alert_type varchar(20) NOT NULL,
            reference varchar(40) NOT NULL,
            sent_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, vehicle_id, alert_type, reference)
        )');
        DB::statement('CREATE INDEX vehicle_service_records_lookup ON vehicle_service_records (organization_id, vehicle_id, serviced_on)');
        DB::statement('CREATE INDEX vehicle_fuel_records_lookup ON vehicle_fuel_records (organization_id, vehicle_id, filled_on)');

        foreach (['vehicle_service_records', 'vehicle_fuel_records', 'vehicle_alert_notifications'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement('CREATE POLICY '.$table.'_tenant_isolation ON '.$table.' USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS vehicle_alert_notifications');
        DB::statement('DROP TABLE IF EXISTS vehicle_fuel_records');
        DB::statement('DROP TABLE IF EXISTS vehicle_service_records');
        DB::statement('ALTER TABLE vehicles DROP COLUMN service_interval_days, DROP COLUMN service_interval_km, DROP COLUMN last_service_km, DROP COLUMN odometer_km, DROP COLUMN insurance_expiry, DROP COLUMN inspection_expiry');
    }
};
