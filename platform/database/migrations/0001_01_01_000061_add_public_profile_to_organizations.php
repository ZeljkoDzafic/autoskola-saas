<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Javni profil skole u imeniku: opis, kontakt i radno vrijeme koje skola uredjuje u Practice panelu, i oznaka "verifikovana skola"
// koju daje samo platformski administrator. `organizations` je globalna tabela bez RLS (javni imenik je cita); ne sadrzi licne podatke polaznika.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE organizations
            ADD COLUMN description text CHECK (description IS NULL OR char_length(description) <= 2000),
            ADD COLUMN contact_phone varchar(40),
            ADD COLUMN contact_email varchar(254),
            ADD COLUMN opening_hours varchar(300),
            ADD COLUMN verified_at timestamptz');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE organizations DROP COLUMN description, DROP COLUMN contact_phone, DROP COLUMN contact_email, DROP COLUMN opening_hours, DROP COLUMN verified_at');
    }
};
