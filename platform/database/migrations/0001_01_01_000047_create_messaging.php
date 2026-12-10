<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Opt-in evidencija po kanalu i dnevnik poslanih poruka (idempotentnost podsjetnika preko dedupe_key).
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE messaging_consents (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            channel varchar(10) NOT NULL CHECK (channel IN ('sms', 'viber', 'telegram', 'email')),
            address text,
            opted_in_at timestamptz,
            opted_out_at timestamptz,
            source varchar(30) NOT NULL DEFAULT 'portal',
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, student_id, channel)
        )");
        DB::statement("CREATE TABLE message_log (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid REFERENCES students(id) ON DELETE SET NULL,
            channel varchar(10) NOT NULL,
            template varchar(40) NOT NULL,
            dedupe_key varchar(120),
            status varchar(10) NOT NULL CHECK (status IN ('sent', 'failed', 'skipped')),
            provider_ref varchar(120),
            error varchar(200),
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement("CREATE UNIQUE INDEX message_log_dedupe ON message_log (organization_id, dedupe_key) WHERE status = 'sent' AND dedupe_key IS NOT NULL");

        foreach (['messaging_consents', 'message_log'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement('CREATE POLICY '.$table.'_tenant_isolation ON '.$table.' USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS message_log');
        DB::statement('DROP TABLE IF EXISTS messaging_consents');
    }
};
