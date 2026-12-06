<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 22 "Test pokusaji".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE test_attempts (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              student_id uuid NOT NULL REFERENCES students(id),
              question_bank_id uuid NOT NULL REFERENCES question_banks(id),
              status text NOT NULL DEFAULT 'in_progress'
                CHECK (status IN ('in_progress','completed','abandoned')),
              score integer,
              max_score integer,
              started_at timestamptz NOT NULL DEFAULT now(),
              finished_at timestamptz,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('test_attempts');
    }
};