<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tabele sa organization_id koje do sada nisu imale RLS politiku (simulators,
// simulator_bookings, student_progress). Politika je ista kao u novijim migracijama:
// prazna ili nepostavljena sesijska varijabla znaci nula redova (fail-closed), ne greska u castu.
return new class extends Migration
{
    /** @var list<string> */
    private const array TABLES = ['simulators', 'simulator_bookings', 'student_progress'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_tenant_isolation ON {$table}
                USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
                WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }
    }
};
