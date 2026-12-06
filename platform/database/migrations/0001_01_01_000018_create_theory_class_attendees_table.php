<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 18 "Teorija prisustvo".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE theory_class_attendees (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              theory_class_id uuid NOT NULL REFERENCES theory_classes(id),
              student_id uuid NOT NULL REFERENCES students(id),
              attended boolean NOT NULL DEFAULT false,
              created_at timestamptz NOT NULL DEFAULT now(),
              UNIQUE (theory_class_id, student_id)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('theory_class_attendees');
    }
};