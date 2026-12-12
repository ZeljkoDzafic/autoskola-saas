<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// TOP 5 pametnih dorada (PAMETNE-DORADE-2026-12, Vozacka): rokovi polaznika, razmaknuto ponavljanje pogresnih pitanja,
// interni uslovi skole za prijavu ispita i potpis na upisu. Sve nove tabele: RLS + FORCE RLS + politika po organization_id.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    private const array TABLES = ['student_deadlines', 'student_question_state', 'exam_requirement_settings'];

    public function up(): void
    {
        // Rok polaznika: tip (iz config/reminders.php), opcioni naziv i kratka biljeska. NE cuva se sadrzaj ni dijagnoza ljekarskog uvjerenja.
        DB::statement('CREATE TABLE student_deadlines (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            enrollment_id uuid REFERENCES enrollments(id) ON DELETE SET NULL,
            kind varchar(30) NOT NULL,
            label varchar(80),
            due_on date NOT NULL,
            note varchar(200),
            done_at timestamptz,
            school_notified_level varchar(10) CHECK (school_notified_level IN (\'soon\', \'expired\')),
            school_notified_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('CREATE INDEX student_deadlines_open ON student_deadlines (organization_id, due_on) WHERE done_at IS NULL');
        DB::statement('CREATE INDEX student_deadlines_student ON student_deadlines (organization_id, student_id)');

        // Leitner stanje po polazniku i pitanju (samo pitanja na kojima je polaznik pogrijesio).
        DB::statement('CREATE TABLE student_question_state (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            question_id uuid NOT NULL REFERENCES questions(id) ON DELETE CASCADE,
            box smallint NOT NULL DEFAULT 1 CHECK (box BETWEEN 1 AND 10),
            due_on date NOT NULL,
            times_correct integer NOT NULL DEFAULT 0 CHECK (times_correct >= 0),
            times_wrong integer NOT NULL DEFAULT 0 CHECK (times_wrong >= 0),
            last_correct boolean NOT NULL,
            last_answered_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, student_id, question_id)
        )');
        DB::statement('CREATE INDEX student_question_state_due ON student_question_state (organization_id, student_id, due_on)');

        // Interni uslovi skole po kategoriji; NULL = uslov se ne trazi. Nisu sluzbeni propis i ne odlucuju o pravu na prijavu ispita.
        DB::statement('CREATE TABLE exam_requirement_settings (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            category varchar(10) NOT NULL,
            min_driving_minutes integer CHECK (min_driving_minutes >= 0),
            min_theory_hours numeric(5,1) CHECK (min_theory_hours >= 0),
            min_simulator_minutes integer CHECK (min_simulator_minutes >= 0),
            min_passed_practice_tests integer CHECK (min_passed_practice_tests >= 0),
            require_signoff boolean NOT NULL DEFAULT false,
            note varchar(300),
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, category)
        )');

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement('CREATE POLICY '.$table.'_tenant_isolation ON '.$table.' USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        }

        DB::statement('ALTER TABLE enrollments
            ADD COLUMN requirements_signed_off_at timestamptz,
            ADD COLUMN requirements_signed_off_by uuid REFERENCES users(id)');

        DB::statement('ALTER TABLE test_attempts DROP CONSTRAINT test_attempts_mode_check');
        DB::statement("ALTER TABLE test_attempts ADD CONSTRAINT test_attempts_mode_check CHECK (mode IN ('exam', 'practice', 'random', 'mistakes', 'due'))");
    }

    public function down(): void
    {
        DB::statement("UPDATE test_attempts SET mode = 'mistakes' WHERE mode = 'due'");
        DB::statement('ALTER TABLE test_attempts DROP CONSTRAINT test_attempts_mode_check');
        DB::statement("ALTER TABLE test_attempts ADD CONSTRAINT test_attempts_mode_check CHECK (mode IN ('exam', 'practice', 'random', 'mistakes'))");
        DB::statement('ALTER TABLE enrollments DROP COLUMN requirements_signed_off_by, DROP COLUMN requirements_signed_off_at');
        foreach (array_reverse(self::TABLES) as $table) {
            DB::statement("DROP TABLE IF EXISTS {$table}");
        }
    }
};
