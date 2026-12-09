<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 04 "Instruktori".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE instructors (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              user_id uuid UNIQUE REFERENCES users(id),
              location_id uuid REFERENCES locations(id),
              display_name text NOT NULL,
              status text NOT NULL DEFAULT 'active'
                CHECK (status IN ('active','inactive','suspended')),
              license_number text,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('instructors');
    }
};
