<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Evidencija pristanka na uslove korištenja i politiku privatnosti pri registraciji (docs/LEGAL.md): verzija paketa dokumenata i vrijeme.
// Identitetska (globalna) tabela kao `users` i `account_requests`: nema organization_id, pa nema RLS (konvencija repoa za tabele vezane za nalog).
// Ne dira marketing_consents (to je pristanak za poruke po školi). Red ne sadrži lične podatke osim veze na nalog; kaskadno se briše sa nalogom.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE TABLE legal_acceptances (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            version varchar(40) NOT NULL,
            documents jsonb NOT NULL DEFAULT '[]'::jsonb,
            source varchar(30) NOT NULL CHECK (source IN ('demo_registration', 'school_invite')),
            accepted_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX legal_acceptances_user ON legal_acceptances (user_id, accepted_at)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS legal_acceptances');
    }
};
