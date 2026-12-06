<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 02 "Identitet i tenancy".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE users (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              email citext UNIQUE,
              phone text,
              password_hash text,
              locale varchar(10) NOT NULL DEFAULT 'bs',
              mfa_required boolean NOT NULL DEFAULT false,
              is_platform_admin boolean NOT NULL DEFAULT false,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");

        Schema::create('organizations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->text('legal_name');
            $table->text('public_name');
            $table->char('country_code', 2);
            $table->text('subdivision_code')->nullable();
            $table->text('status')->default('pending');
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('organization_memberships', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('organization_id')->references('id')->on('organizations');
            $table->foreignUuid('user_id')->references('id')->on('users');
            $table->text('role');
            $table->jsonb('permissions')->default('[]');
            $table->date('active_from')->useCurrent();
            $table->date('active_until')->nullable();
            $table->unique(['organization_id', 'user_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_memberships');
        Schema::dropIfExists('organizations');
        Schema::dropIfExists('users');
    }
};
