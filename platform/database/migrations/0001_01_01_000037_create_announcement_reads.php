<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE platform_announcements ADD CONSTRAINT platform_announcements_org_id_unique UNIQUE (organization_id, id)');
        Schema::create('announcement_reads', function (Blueprint $table): void {
            $table->foreignUuid('organization_id')->constrained();
            $table->uuid('announcement_id');
            $table->foreignUuid('user_id')->constrained();
            $table->timestampTz('read_at')->useCurrent();
            $table->primary(['organization_id', 'announcement_id', 'user_id']);
            $table->foreign(['organization_id', 'announcement_id'])->references(['organization_id', 'id'])->on('platform_announcements')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE announcement_reads ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE announcement_reads FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY announcement_reads_scope ON announcement_reads
            USING (current_setting('autoskola.platform_operations', true) = 'enabled'
                OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
            WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)");
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        DB::statement('ALTER TABLE platform_announcements DROP CONSTRAINT platform_announcements_org_id_unique');
    }
};
