<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 24 "Polaznik progres".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE student_progress (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              student_id uuid NOT NULL REFERENCES students(id),
              category text NOT NULL,
              lessons_completed integer NOT NULL DEFAULT 0,
              theory_hours integer NOT NULL DEFAULT 0,
              simulator_hours integer NOT NULL DEFAULT 0,
              tests_passed integer NOT NULL DEFAULT 0,
              tests_failed integer NOT NULL DEFAULT 0,
              last_activity_at timestamptz,
              created_at timestamptz NOT NULL DEFAULT now(),
              updated_at timestamptz NOT NULL DEFAULT now(),
              UNIQUE (student_id, category)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('student_progress');
    }
};