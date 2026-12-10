<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// T-23: izvor, licenca i verzija banke pitanja. Postojece banke ostaju 'unspecified' (UI ih oznacava kao "izvor nije naveden");
// nova banka ne moze biti 'unspecified'. Nijedna vrijednost ne znaci "sluzbena pitanja" - to ne tvrdimo bez dokaza.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE question_banks
            ADD COLUMN source_type varchar(20) NOT NULL DEFAULT 'unspecified' CHECK (source_type IN ('unspecified', 'school_own', 'licensed', 'open_license')),
            ADD COLUMN source_name text,
            ADD COLUMN license_name text,
            ADD COLUMN source_version varchar(40),
            ADD COLUMN source_url text,
            ADD COLUMN source_checked_on date");
        DB::statement("ALTER TABLE question_banks ADD CONSTRAINT question_banks_source_complete CHECK (
            source_type = 'unspecified'
            OR (source_name IS NOT NULL AND length(btrim(source_name)) > 0
                AND (source_type = 'school_own' OR (license_name IS NOT NULL AND length(btrim(license_name)) > 0)))
        )");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE question_banks DROP CONSTRAINT question_banks_source_complete');
        DB::statement('ALTER TABLE question_banks DROP COLUMN source_type, DROP COLUMN source_name, DROP COLUMN license_name, DROP COLUMN source_version, DROP COLUMN source_url, DROP COLUMN source_checked_on');
    }
};
