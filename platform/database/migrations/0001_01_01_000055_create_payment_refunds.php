<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// T-27: povrat online uplate (cijeli iznos). Najvise jedan neuspjeli-ili-uspjeli povrat po uplati: djelimicno unique indeks
// (pending i succeeded); neuspjeli pokusaj ostaje kao istorija i dozvoljava novi.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE payment_refunds (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            payment_id uuid NOT NULL REFERENCES payments(id),
            payment_intent_id uuid NOT NULL REFERENCES payment_intents(id),
            provider varchar(20) NOT NULL,
            amount numeric(12,2) NOT NULL CHECK (amount > 0),
            currency char(3) NOT NULL,
            status varchar(12) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'succeeded', 'failed')),
            reason varchar(200),
            provider_reference varchar(120),
            failure_reason varchar(200),
            requested_by uuid REFERENCES users(id),
            created_at timestamptz NOT NULL DEFAULT now(),
            completed_at timestamptz
        )");
        DB::statement("CREATE UNIQUE INDEX payment_refunds_one_active ON payment_refunds (payment_id) WHERE status IN ('pending', 'succeeded')");
        DB::statement('ALTER TABLE payment_refunds ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE payment_refunds FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY payment_refunds_tenant_isolation ON payment_refunds USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS payment_refunds');
    }
};
