<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// B4: API kljucevi po skoli. Tajna se prikazuje JEDNOM; u bazi je samo SHA-256 (tajna ima 192+ bita entropije) i prefiks za prepoznavanje.
// Kljuc nosi organization_id u formatu (`vzk.<org>.<id>.<tajna>`) da se RLS varijabla postavi prije pretrage reda.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE api_keys (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            name text NOT NULL,
            prefix text NOT NULL,
            key_hash text NOT NULL,
            scopes jsonb NOT NULL DEFAULT '[]',
            rate_limit_per_minute integer NOT NULL DEFAULT 60 CHECK (rate_limit_per_minute BETWEEN 1 AND 600),
            expires_at timestamptz NOT NULL,
            last_used_at timestamptz,
            revoked_at timestamptz,
            created_by_user_id uuid REFERENCES users(id),
            rotated_from_id uuid REFERENCES api_keys(id),
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX api_keys_org_idx ON api_keys (organization_id, revoked_at)');
        DB::statement('ALTER TABLE api_keys ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE api_keys FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY api_keys_tenant_isolation ON api_keys USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS api_keys');
    }
};
