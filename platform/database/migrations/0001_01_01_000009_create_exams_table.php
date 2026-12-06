<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades.Schema;

// db/schema.sql sekcija 09 "Ispiti / testovi za polaganje".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE exams (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              enrollment_id uuid NOT NULL REFERENCES enrollments(id),
              student_id uuid NOT NULL REFERENCES students(id),
              exam_type text NOT NULL
                CHECK (exam_type IN ('theory','practical')),
              exam_status text NOT NULL DEFAULT 'scheduled'
                CHECK (exam_status IN ('scheduled','passed','failed','cancelled','no_show')),
              instructor_id uuid REFERENCES instructors(id),
              vehicle_id uuid REFERENCES vehicles(id),
              scheduled_at timestamptz NOT NULL,
              taken_at timestamptz,
              score integer,
              max_score integer,
              result_notes text,
              certificate_issued boolean NOT NULL DEFAULT false,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
