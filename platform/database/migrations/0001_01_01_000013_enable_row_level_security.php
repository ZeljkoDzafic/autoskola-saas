<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// db/schema.sql sekcija 13 "Row Level Security".
// RLS se trenutno koristi kao dodatna linija odbrane na kljucnim tenant-tabelama.
return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'locations', 'instructors', 'vehicles', 'students', 'enrollments',
            'lessons', 'exams', 'invoices', 'payments',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");

            DB::statement("
                CREATE POLICY {$table}_tenant_isolation ON {$table}
                FOR ALL
                TO PUBLIC
                USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
                WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id)
            ");
        }
    }

    public function down(): void
    {
        $tables = [
            'locations', 'instructors', 'vehicles', 'students', 'enrollments',
            'lessons', 'exams', 'invoices', 'payments',
        ];

        foreach ($tables as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }
    }
};
