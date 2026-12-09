<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE enrollments ADD CONSTRAINT enrollments_org_id_unique UNIQUE (organization_id, id)');
        DB::statement('ALTER TABLE lessons ADD CONSTRAINT lessons_org_id_unique UNIQUE (organization_id, id)');
        Schema::create('lesson_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained();
            $table->uuid('enrollment_id');
            $table->foreignUuid('student_id')->constrained();
            $table->uuid('lesson_id')->nullable()->unique();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('status', 12)->default('pending');
            $table->timestampTz('reviewed_at')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign(['organization_id', 'enrollment_id'])->references(['organization_id', 'id'])->on('enrollments');
            $table->foreign(['organization_id', 'lesson_id'])->references(['organization_id', 'id'])->on('lessons');
            $table->index(['organization_id', 'status', 'created_at']);
        });

        DB::statement("ALTER TABLE lesson_requests ADD CONSTRAINT lesson_requests_status_check CHECK (status IN ('pending', 'approved', 'rejected') AND (status = 'approved') = (lesson_id IS NOT NULL) AND ends_at > starts_at)");
        DB::statement("CREATE UNIQUE INDEX lesson_requests_pending_unique ON lesson_requests (organization_id, enrollment_id, starts_at) WHERE status = 'pending'");
        DB::statement('ALTER TABLE lesson_requests ENABLE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY lesson_requests_tenant_isolation ON lesson_requests
            USING (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)
            WITH CHECK (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)");
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_requests');
        DB::statement('ALTER TABLE lessons DROP CONSTRAINT lessons_org_id_unique');
        DB::statement('ALTER TABLE enrollments DROP CONSTRAINT enrollments_org_id_unique');
    }
};
