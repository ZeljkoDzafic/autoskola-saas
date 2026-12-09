<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Fiskalni trag na fakturi. Sve cetiri kolone se pune zajedno (FiscalizationRouter), a CHECK
// zabranjuje polufiskalizovan red. Fiskalizacija je fail-closed: dok jurisdikcija nije ukljucena
// u config/fiscalization.php ni jedna faktura nema fiskalni trag.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE invoices
            ADD COLUMN fiscal_receipt_number text,
            ADD COLUMN fiscal_jurisdiction text CHECK (fiscal_jurisdiction IN (\'ba-fbih\',\'ba-srp\',\'rs\',\'mk\')),
            ADD COLUMN fiscalized_at timestamptz,
            ADD COLUMN fiscal_payload jsonb');
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_fiscal_trace_complete CHECK (
            (fiscal_receipt_number IS NULL AND fiscal_jurisdiction IS NULL AND fiscalized_at IS NULL AND fiscal_payload IS NULL)
            OR (fiscal_receipt_number IS NOT NULL AND fiscal_jurisdiction IS NOT NULL AND fiscalized_at IS NOT NULL AND fiscal_payload IS NOT NULL)
        )');
        DB::statement('CREATE UNIQUE INDEX idx_invoices_fiscal_receipt
            ON invoices (fiscal_jurisdiction, fiscal_receipt_number)
            WHERE fiscal_receipt_number IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_invoices_fiscal_receipt');
        DB::statement('ALTER TABLE invoices DROP CONSTRAINT IF EXISTS invoices_fiscal_trace_complete');
        DB::statement('ALTER TABLE invoices
            DROP COLUMN fiscal_payload,
            DROP COLUMN fiscalized_at,
            DROP COLUMN fiscal_jurisdiction,
            DROP COLUMN fiscal_receipt_number');
    }
};
