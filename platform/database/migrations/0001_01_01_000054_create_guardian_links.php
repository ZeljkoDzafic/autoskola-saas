<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// T-22: roditeljski/starateljski pristup (read-only) za maloljetnog polaznika. Veza nosi zabiljezen pristanak (ko, osnov, verzija teksta),
// rok vazenja i opoziv; tajna se cuva samo kao SHA-256. Pravni osnov i dob su nepotvrdjeni (advokat).
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE guardian_links (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id),
            guardian_name varchar(120) NOT NULL,
            guardian_email varchar(255),
            relationship varchar(20) NOT NULL CHECK (relationship IN ('parent', 'legal_guardian')),
            consent_basis varchar(20) NOT NULL CHECK (consent_basis IN ('written_on_file', 'in_person')),
            notice_version varchar(20) NOT NULL,
            consent_recorded_by uuid REFERENCES users(id),
            consent_recorded_at timestamptz NOT NULL DEFAULT now(),
            token_hash char(64) NOT NULL UNIQUE,
            expires_at timestamptz NOT NULL,
            revoked_at timestamptz,
            last_used_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX guardian_links_student ON guardian_links (organization_id, student_id)');
        DB::statement('ALTER TABLE guardian_links ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guardian_links FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY guardian_links_tenant_isolation ON guardian_links USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS guardian_links');
    }
};
