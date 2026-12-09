<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE theory_classes ADD CONSTRAINT theory_classes_org_id_unique UNIQUE (organization_id, id)');
        Schema::create('training_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained();
            $table->uuid('theory_class_id');
            $table->string('title', 140);
            $table->text('instructions');
            $table->text('material_url')->nullable();
            $table->timestampTz('due_at')->nullable();
            $table->boolean('published')->default(false);
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'theory_class_id'])->references(['organization_id', 'id'])->on('theory_classes');
            $table->index(['organization_id', 'theory_class_id']);
        });
        Schema::create('training_submissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained();
            $table->uuid('assignment_id');
            $table->foreignUuid('student_id')->constrained();
            $table->timestampTz('submitted_at')->useCurrent();
            $table->unique(['organization_id', 'assignment_id', 'student_id']);
            $table->foreign(['organization_id', 'assignment_id'])->references(['organization_id', 'id'])->on('training_assignments');
        });

        foreach (['training_assignments', 'training_submissions'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_scope ON {$table}
                USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
                WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('training_submissions');
        Schema::dropIfExists('training_assignments');
        DB::statement('ALTER TABLE theory_classes DROP CONSTRAINT theory_classes_org_id_unique');
    }
};
