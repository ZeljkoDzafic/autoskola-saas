<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_owner_invites', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->unique()->constrained();
            $table->string('email');
            $table->char('secret_hash', 64);
            $table->timestampTz('expires_at');
            $table->timestampTz('accepted_at')->nullable();
        });

        DB::statement('ALTER TABLE school_owner_invites ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE school_owner_invites FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY school_owner_invites_scope ON school_owner_invites
            USING (current_setting('autoskola.platform_operations', true) = 'enabled'
                OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
            WITH CHECK (current_setting('autoskola.platform_operations', true) = 'enabled'
                OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)");
    }

    public function down(): void
    {
        Schema::dropIfExists('school_owner_invites');
    }
};
