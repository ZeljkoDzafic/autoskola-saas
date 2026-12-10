<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Podrazumijevani jezik novih korisnika i polaznika je srpski (latinica). Postojeci redovi se ne diraju.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users ALTER COLUMN locale SET DEFAULT 'sr'");
        DB::statement("ALTER TABLE students ALTER COLUMN locale SET DEFAULT 'sr'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users ALTER COLUMN locale SET DEFAULT 'bs'");
        DB::statement("ALTER TABLE students ALTER COLUMN locale SET DEFAULT 'bs'");
    }
};
