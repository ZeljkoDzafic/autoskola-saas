<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 15 "Simulator vožnje".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE simulators (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              name text NOT NULL,
              location_id uuid REFERENCES locations(id),
              status text NOT NULL DEFAULT 'active'
                CHECK (status IN ('active','maintenance','unavailable')),
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('simulators');
    }
};