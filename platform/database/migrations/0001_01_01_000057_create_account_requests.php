<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// B1: zahtjevi za brisanje i izvoz naloga polaznika. Identitetska (globalna) tabela kao `users`: nema organization_id, pa nema RLS.
// Tajna iz linka se cuva samo kao SHA-256; zahtjev je jednokratan (confirmed_at), brisanje ima grace period (scheduled_for).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE TABLE account_requests (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            kind varchar(10) NOT NULL CHECK (kind IN ('erasure', 'export')),
            token_hash char(64) NOT NULL UNIQUE,
            link_expires_at timestamptz NOT NULL,
            confirmed_at timestamptz,
            scheduled_for date,
            executed_at timestamptz,
            cancelled_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX account_requests_due ON account_requests (scheduled_for) WHERE executed_at IS NULL AND cancelled_at IS NULL AND scheduled_for IS NOT NULL');
        DB::statement('CREATE INDEX account_requests_user ON account_requests (user_id, kind)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS account_requests');
    }
};
