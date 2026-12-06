<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 16 "Simulator rezervacije".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE simulator_bookings (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              student_id uuid NOT NULL REFERENCES students(id),
              simulator_id uuid NOT NULL REFERENCES simulators(id),
              starts_at timestamptz NOT NULL,
              ends_at timestamptz NOT NULL,
              status text NOT NULL DEFAULT 'scheduled'
                CHECK (status IN ('scheduled','completed','cancelled','no_show')),
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('simulator_bookings');
    }
};