<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Dvostepena prijava osoblja u panele (Filament EmailAuthentication): jednokratni kod na e-mail.
// `has_email_authentication` = korisnik je potvrdio kod na e-mail i od tada ga panel trazi pri
// svakoj prijavi. Obaveznost za cijelo osoblje odredjuje config('security.staff_mfa_required').
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users ADD COLUMN has_email_authentication boolean NOT NULL DEFAULT false');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP COLUMN has_email_authentication');
    }
};
