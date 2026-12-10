<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// T-28: jednokratni kodovi za vezivanje Telegram/Viber naloga polaznika (deep link). U bazi je samo SHA-256, kod vrijedi 15 minuta.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE messaging_link_codes (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            channel varchar(10) NOT NULL CHECK (channel IN ('telegram', 'viber')),
            code_hash char(64) NOT NULL UNIQUE,
            expires_at timestamptz NOT NULL,
            used_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX messaging_link_codes_student ON messaging_link_codes (organization_id, student_id, channel)');
        DB::statement('ALTER TABLE messaging_link_codes ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE messaging_link_codes FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY messaging_link_codes_tenant_isolation ON messaging_link_codes USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS messaging_link_codes');
    }
};
