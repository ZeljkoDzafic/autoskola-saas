<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 20 "Pitanja".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE questions (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              question_bank_id uuid NOT NULL REFERENCES question_banks(id),
              category text NOT NULL,
              area text NOT NULL,
              question_text text NOT NULL,
              correct_answer text NOT NULL,
              explanation text,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};