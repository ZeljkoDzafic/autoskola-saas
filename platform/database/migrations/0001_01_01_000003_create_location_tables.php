<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 03 "Lokacije".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE locations (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              name text NOT NULL,
              timezone text NOT NULL DEFAULT 'Europe/Sarajevo',
              address jsonb NOT NULL DEFAULT '{}',
              active boolean NOT NULL DEFAULT true,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
