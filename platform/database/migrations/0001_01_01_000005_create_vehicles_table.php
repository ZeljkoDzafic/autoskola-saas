<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 05 "Vozila".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE vehicles (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              location_id uuid NOT NULL REFERENCES locations(id),
              license_plate text NOT NULL,
              make text NOT NULL,
              model text NOT NULL,
              category text NOT NULL,
              status text NOT NULL DEFAULT 'active'
                CHECK (status IN ('active','maintenance','retired')),
              has_dual_controls boolean NOT NULL DEFAULT true,
              registration_expiry date NOT NULL,
              last_service_date timestamptz,
              next_service_date timestamptz,
              fuel_capacity numeric(10,2) NOT NULL DEFAULT 0,
              current_fuel numeric(10,2) NOT NULL DEFAULT 0,
              service_cost numeric(12,2) NOT NULL DEFAULT 0,
              fuel_cost numeric(12,2) NOT NULL DEFAULT 0,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
