<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Integracija simulatora vozaca i evidencija voznje (spec 002-simulator-integration): katalog scenarija, dodjele, rezultati sesija i prekrsaji,
// voznja u stvarnom autu (sa ocjenama vjestina i potpisima) i evidencija pravog ispita koju vodi skola (nije sluzbeni dokument).
// Sve nove tabele: organization_id + RLS + FORCE RLS + politika. Lični podaci se ne cuvaju u rezultatima simulatora (samo student_id).
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    private const array TABLES = ['simulator_scenarios', 'simulator_assignments', 'simulator_sessions', 'simulator_violations', 'driving_sessions', 'real_exam_records'];

    public function up(): void
    {
        // Katalog scenarija po skoli. Pravila bodovanja (ruleset) su ugradjena: verzija + prag + tipovi prekrsaja; ilustrativna pravila nisu sluzbena.
        DB::statement('CREATE TABLE simulator_scenarios (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            key varchar(80) NOT NULL,
            version varchar(20) NOT NULL,
            title varchar(160) NOT NULL,
            description varchar(500),
            category varchar(30) NOT NULL DEFAULT \'basics\',
            difficulty smallint NOT NULL DEFAULT 1 CHECK (difficulty BETWEEN 1 AND 3),
            ruleset_key varchar(80) NOT NULL,
            ruleset_version varchar(20) NOT NULL,
            ruleset_official boolean NOT NULL DEFAULT false,
            fail_at_points integer NOT NULL CHECK (fail_at_points > 0),
            violation_rules jsonb NOT NULL DEFAULT \'{}\',
            is_active boolean NOT NULL DEFAULT true,
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, key)
        )');

        DB::statement('CREATE TABLE simulator_assignments (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            scenario_id uuid NOT NULL REFERENCES simulator_scenarios(id) ON DELETE CASCADE,
            assigned_by uuid REFERENCES users(id) ON DELETE SET NULL,
            simulator_booking_id uuid REFERENCES simulator_bookings(id) ON DELETE SET NULL,
            due_on date,
            required_passes smallint NOT NULL DEFAULT 1 CHECK (required_passes BETWEEN 1 AND 20),
            note varchar(200),
            status varchar(12) NOT NULL DEFAULT \'active\' CHECK (status IN (\'active\', \'cancelled\')),
            created_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('CREATE INDEX simulator_assignments_student ON simulator_assignments (organization_id, student_id, status)');

        // Rezultat sesije: idempotentno po (organization_id, client_session_id). `passed` je server-izracunat prema pragu pravila.
        DB::statement('CREATE TABLE simulator_sessions (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            scenario_id uuid NOT NULL REFERENCES simulator_scenarios(id),
            assignment_id uuid REFERENCES simulator_assignments(id) ON DELETE SET NULL,
            simulator_booking_id uuid REFERENCES simulator_bookings(id) ON DELETE SET NULL,
            client_session_id varchar(64) NOT NULL,
            source varchar(10) NOT NULL CHECK (source IN (\'web\', \'cockpit\')),
            station_id varchar(64),
            scenario_key varchar(80) NOT NULL,
            scenario_version varchar(20) NOT NULL,
            ruleset_key varchar(80) NOT NULL,
            ruleset_version varchar(20) NOT NULL,
            started_at timestamptz NOT NULL,
            duration_s integer NOT NULL CHECK (duration_s BETWEEN 0 AND 14400),
            points integer NOT NULL CHECK (points >= 0),
            passed boolean NOT NULL,
            content_hash char(64) NOT NULL,
            replay_meta jsonb,
            received_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, client_session_id)
        )');
        DB::statement('CREATE INDEX simulator_sessions_student ON simulator_sessions (organization_id, student_id, started_at DESC)');

        DB::statement('CREATE TABLE simulator_violations (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            session_id uuid NOT NULL REFERENCES simulator_sessions(id) ON DELETE CASCADE,
            type varchar(60) NOT NULL,
            t_s numeric(8,2) NOT NULL CHECK (t_s >= 0),
            z_m numeric(10,2),
            points smallint NOT NULL CHECK (points >= 0),
            note varchar(200)
        )');
        DB::statement('CREATE INDEX simulator_violations_session ON simulator_violations (organization_id, session_id)');
        DB::statement('CREATE INDEX simulator_violations_type ON simulator_violations (organization_id, type)');

        // Voznja u stvarnom autu. `lesson_id` vezuje zapis za postojeci termin: minute se tada broje iz termina (ne dupliraju se).
        DB::statement('CREATE TABLE driving_sessions (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            enrollment_id uuid REFERENCES enrollments(id) ON DELETE SET NULL,
            instructor_id uuid REFERENCES instructors(id) ON DELETE SET NULL,
            vehicle_id uuid REFERENCES vehicles(id) ON DELETE SET NULL,
            lesson_id uuid REFERENCES lessons(id) ON DELETE SET NULL,
            driven_on date NOT NULL,
            duration_minutes integer NOT NULL CHECK (duration_minutes BETWEEN 1 AND 600),
            route_notes varchar(300),
            topics jsonb NOT NULL DEFAULT \'[]\',
            skill_ratings jsonb NOT NULL DEFAULT \'{}\',
            notes varchar(1000),
            instructor_signed_at timestamptz,
            instructor_signed_by uuid REFERENCES users(id) ON DELETE SET NULL,
            signature_hash char(64),
            student_signed_at timestamptz,
            student_signed_by uuid REFERENCES users(id) ON DELETE SET NULL,
            created_by uuid REFERENCES users(id) ON DELETE SET NULL,
            created_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('CREATE UNIQUE INDEX driving_sessions_lesson ON driving_sessions (organization_id, lesson_id) WHERE lesson_id IS NOT NULL');
        DB::statement('CREATE INDEX driving_sessions_student ON driving_sessions (organization_id, student_id, driven_on DESC)');

        // Evidencija pravog ispita koju vodi skola. NIJE sluzbeni dokument; `committee_ref` je interna oznaka komisije, bez licnih podataka.
        DB::statement('CREATE TABLE real_exam_records (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            enrollment_id uuid REFERENCES enrollments(id) ON DELETE SET NULL,
            exam_id uuid REFERENCES exams(id) ON DELETE SET NULL,
            kind varchar(10) NOT NULL CHECK (kind IN (\'theory\', \'driving\')),
            attempt_no smallint NOT NULL DEFAULT 1 CHECK (attempt_no BETWEEN 1 AND 50),
            taken_on date NOT NULL,
            result varchar(10) NOT NULL CHECK (result IN (\'passed\', \'failed\', \'absent\')),
            score integer CHECK (score IS NULL OR score >= 0),
            committee_ref varchar(60),
            note varchar(300),
            recorded_by uuid REFERENCES users(id) ON DELETE SET NULL,
            created_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('CREATE INDEX real_exam_records_student ON real_exam_records (organization_id, student_id, taken_on DESC)');

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement('CREATE POLICY '.$table.'_tenant_isolation ON '.$table.' USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        }

        DB::statement('ALTER TABLE exam_requirement_settings ADD COLUMN min_simulator_passed_sessions integer CHECK (min_simulator_passed_sessions >= 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE exam_requirement_settings DROP COLUMN min_simulator_passed_sessions');
        foreach (array_reverse(self::TABLES) as $table) {
            DB::statement("DROP TABLE IF EXISTS {$table}");
        }
    }
};
