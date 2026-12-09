<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 06 "Polaznici".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE students (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              user_id uuid REFERENCES users(id) UNIQUE,
              first_name text NOT NULL,
              last_name text NOT NULL,
              email citext,
              phone text,
              jmbg text,
              date_of_birth timestamptz,
              medical_certificate_path text,
              locale text NOT NULL DEFAULT 'bs',
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
