<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Online uplata racuna/rate: namjera placanja (intent) po fakturi. Callback je idempotentan: jedan intent -> najvise jedna uplata.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE payment_intents (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            invoice_id uuid NOT NULL REFERENCES invoices(id),
            student_id uuid NOT NULL REFERENCES students(id),
            installment_position smallint,
            provider varchar(20) NOT NULL,
            order_number varchar(40) NOT NULL,
            amount numeric(12,2) NOT NULL CHECK (amount > 0),
            currency char(3) NOT NULL,
            status varchar(12) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'paid', 'failed', 'cancelled')),
            provider_reference varchar(120),
            payment_id uuid REFERENCES payments(id),
            created_at timestamptz NOT NULL DEFAULT now(),
            completed_at timestamptz,
            UNIQUE (provider, order_number)
        )");
        DB::statement('CREATE INDEX payment_intents_invoice ON payment_intents (organization_id, invoice_id)');
        DB::statement('ALTER TABLE payment_intents ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE payment_intents FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY payment_intents_tenant_isolation ON payment_intents USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS payment_intents');
    }
};
