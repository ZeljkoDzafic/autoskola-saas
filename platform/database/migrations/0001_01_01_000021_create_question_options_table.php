<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 21 "Opcije odgovora".
return new class extends Migration
{
    public function up(): void
    {
        $sql = <<<'SQL'
            CREATE TABLE question_options (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              question_id uuid NOT NULL REFERENCES questions(id) ON DELETE CASCADE,
              option_text text NOT NULL,
              is_correct boolean NOT NULL DEFAULT false,
              sort_order integer NOT NULL DEFAULT 0,
              created_at timestamptz NOT NULL DEFAULT now()
            )
SQL;

        DB::statement($sql);
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};