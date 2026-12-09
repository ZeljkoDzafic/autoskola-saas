<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 07 "Upisi".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE enrollments (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              student_id uuid NOT NULL REFERENCES students(id),
              category text NOT NULL,
              status text NOT NULL DEFAULT 'active',
              enrolled_on timestamptz NOT NULL DEFAULT now(),
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
