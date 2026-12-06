<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 23 "Test odgovori".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE test_answers (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              test_attempt_id uuid NOT NULL REFERENCES test_attempts(id) ON DELETE CASCADE,
              question_id uuid NOT NULL REFERENCES questions(id),
              option_id uuid REFERENCES question_options(id),
              is_correct boolean NOT NULL DEFAULT false,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('test_answers');
    }
};