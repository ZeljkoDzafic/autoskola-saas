<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pretplata na kalendar termina (ICS). Cuva se samo SHA-256 hash tajnog dijela veze; sirova veza se
// prikazuje jednom pri izdavanju, a ponovno izdavanje opoziva staru.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE students ADD COLUMN calendar_token_hash char(64) UNIQUE');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE students DROP COLUMN calendar_token_hash');
    }
};
