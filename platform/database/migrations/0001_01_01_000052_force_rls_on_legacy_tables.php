<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// T-29: FORCE ROW LEVEL SECURITY na starim tabelama (nastale prije migracije 045). Sve vec imaju ENABLE RLS i politiku;
// FORCE dodaje da politika vrijedi i za vlasnika tabele (aplikativna konekcija koja nije superuser). Superuser i dalje zaobilazi RLS.
return new class extends Migration
{
    /** @var list<string> */
    private const array TABLES = [
        'instructors', 'locations', 'students', 'enrollments', 'vehicles', 'exams', 'payments', 'simulators', 'simulator_bookings',
        'question_banks', 'questions', 'theory_classes', 'theory_class_attendees', 'question_options', 'test_attempts',
        'test_answers', 'lesson_requests', 'student_progress', 'invoices', 'lessons',
    ];

    /** Najstarije politike bez NULLIF: prazna sesijska varijabla (zaostala na konekciji iz pula) bi bacila gresku u castu umjesto 0 redova. */
    private const array OLD_POLICIES = ['enrollments', 'exams', 'instructors', 'invoices', 'lessons', 'locations', 'payments', 'students', 'vehicles'];

    private const string NEW = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    private const string OLD = "current_setting('autoskola.organization_id', true)::uuid = organization_id";

    public function up(): void
    {
        $this->policies(self::NEW);
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        }
    }

    private function policies(string $expression): void
    {
        foreach (self::OLD_POLICIES as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            DB::statement("CREATE POLICY {$table}_tenant_isolation ON {$table} USING ({$expression}) WITH CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        $this->policies(self::OLD);
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY");
        }
    }
};
