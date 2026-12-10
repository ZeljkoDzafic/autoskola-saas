<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Podaci za evidencije po BiH Pravilniku (Sl. glasnik BiH 46/12 i izmjene): polja matične knjige (čl. 29),
// podaci za dnevnik teorijske nastave (Prilog 6) i dnevnik rada instruktora (Prilog 7), te status odluke o
// elektronskom vođenju (čl. 31 st. 2). Sve je interna evidencija, ne službeni obrazac.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement('CREATE TABLE enrollment_register_entries (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            enrollment_id uuid NOT NULL UNIQUE REFERENCES enrollments(id) ON DELETE CASCADE,
            register_number integer NOT NULL CHECK (register_number > 0),
            father_name varchar(100),
            birth_place varchar(120),
            residence_address varchar(200),
            medical_certificate_number varchar(60),
            medical_certificate_issuer varchar(160),
            theory_certificate_date date,
            theory_certificate_number varchar(60),
            first_aid_certificate_date date,
            first_aid_certificate_number varchar(60),
            driving_certificate_date date,
            driving_certificate_number varchar(60),
            remark text,
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, register_number)
        )');

        DB::statement("CREATE TABLE register_settings (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL UNIQUE REFERENCES organizations(id),
            electronic_decision_status varchar(10) NOT NULL DEFAULT 'pending' CHECK (electronic_decision_status IN ('pending', 'approved')),
            decision_reference varchar(200),
            decided_on date,
            class_hour_minutes smallint NOT NULL DEFAULT 45 CHECK (class_hour_minutes BETWEEN 10 AND 120),
            created_at timestamptz NOT NULL DEFAULT now()
        )");

        foreach (['enrollment_register_entries', 'register_settings'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement('CREATE POLICY '.$table.'_tenant_isolation ON '.$table.' USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        }

        DB::statement('ALTER TABLE theory_classes ADD COLUMN group_label varchar(60)');
        DB::statement('ALTER TABLE lessons
            ADD COLUMN training_unit varchar(200),
            ADD COLUMN km_start integer CHECK (km_start >= 0),
            ADD COLUMN km_end integer CHECK (km_end >= 0),
            ADD CONSTRAINT lessons_km_order_check CHECK (km_end IS NULL OR km_start IS NULL OR km_end >= km_start)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE lessons DROP CONSTRAINT IF EXISTS lessons_km_order_check, DROP COLUMN km_end, DROP COLUMN km_start, DROP COLUMN training_unit');
        DB::statement('ALTER TABLE theory_classes DROP COLUMN group_label');
        DB::statement('DROP TABLE IF EXISTS register_settings');
        DB::statement('DROP TABLE IF EXISTS enrollment_register_entries');
    }
};
