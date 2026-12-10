<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// B2: marketinski pristanak (zasebna tabela od kanala opt-in-a). Opoziv postavlja revoked_at, red se ne brise (dokaz pristanka i opoziva);
// verzija teksta (notice_version) cuva koji je tekst polaznik prihvatio. Pristanak je po skoli i po namjeni.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE marketing_consents (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id),
            purpose varchar(30) NOT NULL CHECK (purpose IN ('exam_messages')),
            source varchar(20) NOT NULL CHECK (source IN ('student_portal', 'in_school')),
            notice_version varchar(30) NOT NULL,
            recorded_by_user_id uuid REFERENCES users(id),
            granted_at timestamptz NOT NULL DEFAULT now(),
            revoked_at timestamptz,
            revoked_by_user_id uuid REFERENCES users(id)
        )");
        DB::statement('CREATE UNIQUE INDEX marketing_consents_active ON marketing_consents (organization_id, student_id, purpose) WHERE revoked_at IS NULL');
        DB::statement('ALTER TABLE marketing_consents ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE marketing_consents FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY marketing_consents_tenant_isolation ON marketing_consents USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS marketing_consents');
    }
};
