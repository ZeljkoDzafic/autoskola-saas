<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('theory_class_attendees', fn (Blueprint $table) => $table->string('attendance_status', 20)->default('pending'));
        DB::statement("UPDATE theory_class_attendees SET attendance_status = 'present' WHERE attended");
        DB::statement("ALTER TABLE theory_class_attendees ADD CONSTRAINT theory_attendance_status_check CHECK (attendance_status IN ('pending', 'present', 'absent', 'excused'))");

        foreach (['theory_classes', 'theory_class_attendees'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_tenant_isolation ON {$table}
                USING (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)
                WITH CHECK (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)");
        }
    }

    public function down(): void
    {
        foreach (['theory_classes', 'theory_class_attendees'] as $table) {
            DB::statement("DROP POLICY {$table}_tenant_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }

        Schema::table('theory_class_attendees', fn (Blueprint $table) => $table->dropColumn('attendance_status'));
    }
};
