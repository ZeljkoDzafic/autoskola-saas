<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 08 "Lekcije vožnje".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE lessons (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              enrollment_id uuid NOT NULL REFERENCES enrollments(id),
              instructor_id uuid NOT NULL REFERENCES instructors(id),
              vehicle_id uuid NOT NULL REFERENCES vehicles(id),
              lesson_status text NOT NULL DEFAULT 'scheduled'
                CHECK (lesson_status IN ('scheduled','in_progress','completed','cancelled','no_show')),
              starts_at timestamptz NOT NULL,
              ends_at timestamptz NOT NULL,
              notes text,
              created_at timestamptz NOT NULL DEFAULT now(),
              CHECK (starts_at < ends_at)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
