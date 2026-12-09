<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_memberships', fn (Blueprint $table) => $table->boolean('marketing_opt_in')->default(false));
        Schema::create('platform_announcements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained();
            $table->string('kind', 16);
            $table->string('title', 120);
            $table->text('body');
            $table->timestampTz('published_at');
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('withdrawn_at')->nullable();
            $table->index(['organization_id', 'published_at']);
        });
        Schema::create('simulator_licenses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained();
            $table->string('label', 100);
            $table->char('secret_hash', 64);
            $table->uuid('installation_id')->nullable();
            $table->string('client_version', 40)->nullable();
            $table->timestampTz('issued_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('last_checked_at')->nullable();
            $table->index(['organization_id', 'issued_at']);
        });

        DB::statement("ALTER TABLE platform_announcements ADD CONSTRAINT platform_announcements_kind_check CHECK (kind IN ('service', 'promotion'))");
        DB::statement('ALTER TABLE simulator_licenses ADD CONSTRAINT simulator_licenses_term_check CHECK (expires_at > issued_at)');
        foreach (['platform_announcements', 'simulator_licenses'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_scope ON {$table}
                USING (current_setting('autoskola.platform_operations', true) = 'enabled'
                    OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
                WITH CHECK (current_setting('autoskola.platform_operations', true) = 'enabled'
                    OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('simulator_licenses');
        Schema::dropIfExists('platform_announcements');
        Schema::table('organization_memberships', fn (Blueprint $table) => $table->dropColumn('marketing_opt_in'));
    }
};
