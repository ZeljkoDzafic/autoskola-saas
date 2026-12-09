<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_options', fn (Blueprint $table) => $table->uuid('organization_id')->nullable());
        DB::statement('UPDATE question_options o SET organization_id = q.organization_id FROM questions q WHERE q.id = o.question_id');
        DB::statement('ALTER TABLE question_options ALTER COLUMN organization_id SET NOT NULL');
        DB::statement('ALTER TABLE questions ADD CONSTRAINT questions_org_id_unique UNIQUE (organization_id, id)');
        DB::statement('ALTER TABLE question_options ADD CONSTRAINT question_options_org_question_fk FOREIGN KEY (organization_id, question_id) REFERENCES questions (organization_id, id) ON DELETE CASCADE');
        Schema::table('test_attempts', fn (Blueprint $table) => $table->jsonb('question_snapshot')->nullable());

        foreach (['question_banks', 'questions', 'question_options', 'test_attempts', 'test_answers'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_tenant_isolation ON {$table}
                USING (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)
                WITH CHECK (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)");
        }
    }

    public function down(): void
    {
        foreach (['question_banks', 'questions', 'question_options', 'test_attempts', 'test_answers'] as $table) {
            DB::statement("DROP POLICY {$table}_tenant_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }

        DB::statement('ALTER TABLE question_options DROP CONSTRAINT question_options_org_question_fk');
        DB::statement('ALTER TABLE questions DROP CONSTRAINT questions_org_id_unique');
        Schema::table('question_options', fn (Blueprint $table) => $table->dropColumn('organization_id'));
        Schema::table('test_attempts', fn (Blueprint $table) => $table->dropColumn('question_snapshot'));
    }
};
