<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 17 "Teorijska nastava".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE theory_classes (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              instructor_id uuid NOT NULL REFERENCES instructors(id),
              location_id uuid NOT NULL REFERENCES locations(id),
              title text NOT NULL,
              category text NOT NULL,
              starts_at timestamptz NOT NULL,
              ends_at timestamptz NOT NULL,
              capacity integer NOT NULL DEFAULT 20,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('theory_classes');
    }
};