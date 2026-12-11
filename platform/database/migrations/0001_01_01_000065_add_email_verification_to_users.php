<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// E-mail verifikacija za nalog otvoren kroz javni demo test (polaznik bez skole). `email_verification_pending` je true samo za takve
// naloge dok ne otvore vezu iz poruke; nalozi koje otvara skola (pozivnice) se ne mijenjaju.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users ADD COLUMN email_verified_at timestamptz');
        DB::statement('ALTER TABLE users ADD COLUMN email_verification_pending boolean NOT NULL DEFAULT false');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS email_verification_pending');
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS email_verified_at');
    }
};
