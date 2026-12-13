<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Talas 4 (PAMETNE-DORADE-2026-12, Vozacka, prijedlozi 7-9 i ostatak TOP 5): veza roka sa ispitom, obavijest skrbniku (uz pristanak),
// obavijest instruktoru o polaznicima u riziku, opcioni podsjetnik za ponavljanje, serije termina voznje, ocjene vjestina po terminu
// i pseudonimna rang lista (opt-in). Sve nove tabele: RLS + FORCE RLS + politika po organization_id.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    private const array TABLES = ['instructor_risk_notices', 'lesson_series', 'lesson_skill_ratings', 'leaderboard_participants'];

    public function up(): void
    {
        DB::statement('ALTER TABLE student_deadlines
            ADD COLUMN exam_id uuid REFERENCES exams(id) ON DELETE SET NULL,
            ADD COLUMN guardian_notified_at timestamptz');
        DB::statement('CREATE INDEX student_deadlines_exam ON student_deadlines (organization_id, exam_id) WHERE exam_id IS NOT NULL');

        // Pristanak za obavijesti skrbniku o rokovima se biljezi pri izdavanju veze; bez njega se nista ne salje.
        DB::statement('ALTER TABLE guardian_links ADD COLUMN notify_deadlines boolean NOT NULL DEFAULT false');
        DB::statement('ALTER TABLE students ADD COLUMN review_reminder_opt_in boolean NOT NULL DEFAULT false');

        DB::statement("CREATE TABLE instructor_risk_notices (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            instructor_id uuid NOT NULL REFERENCES instructors(id) ON DELETE CASCADE,
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            reason varchar(20) NOT NULL CHECK (reason IN ('inactive', 'declining')),
            notified_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX instructor_risk_notices_lookup ON instructor_risk_notices (organization_id, instructor_id, student_id, notified_at)');

        DB::statement('CREATE TABLE lesson_series (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            enrollment_id uuid NOT NULL REFERENCES enrollments(id) ON DELETE CASCADE,
            instructor_id uuid NOT NULL REFERENCES instructors(id),
            vehicle_id uuid NOT NULL REFERENCES vehicles(id),
            first_starts_at timestamptz NOT NULL,
            duration_minutes smallint NOT NULL CHECK (duration_minutes BETWEEN 15 AND 240),
            weeks smallint NOT NULL CHECK (weeks BETWEEN 1 AND 26),
            weekdays smallint[] NOT NULL,
            created_by uuid REFERENCES users(id),
            created_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('ALTER TABLE lessons ADD COLUMN series_id uuid REFERENCES lesson_series(id) ON DELETE SET NULL');
        DB::statement('CREATE INDEX lessons_series ON lessons (organization_id, series_id) WHERE series_id IS NOT NULL');

        // Ocjena vjestine na terminu voznje: 0 nije poceo, 1 uci, 2 samostalno. Interna evidencija skole, ne sluzbena.
        DB::statement('CREATE TABLE lesson_skill_ratings (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            lesson_id uuid NOT NULL REFERENCES lessons(id) ON DELETE CASCADE,
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            skill varchar(30) NOT NULL,
            level smallint NOT NULL CHECK (level BETWEEN 0 AND 2),
            rated_by uuid REFERENCES users(id),
            rated_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (lesson_id, skill)
        )');
        DB::statement('CREATE INDEX lesson_skill_ratings_student ON lesson_skill_ratings (organization_id, student_id, skill, rated_at)');

        // Rang lista pod pseudonimom: opt-in, pseudonim je jedinstven u skoli; maloljetnici ne ucestvuju dok to nije odobreno (config).
        DB::statement('CREATE TABLE leaderboard_participants (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            pseudonym varchar(40) NOT NULL,
            opted_in_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, student_id),
            UNIQUE (organization_id, pseudonym)
        )');

        // Opcione koordinate skole za udaljenost u imeniku (unosi skola; bez vanjskog provajdera mape).
        DB::statement('ALTER TABLE organizations
            ADD COLUMN latitude numeric(8,5) CHECK (latitude BETWEEN -90 AND 90),
            ADD COLUMN longitude numeric(8,5) CHECK (longitude BETWEEN -180 AND 180)');

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement('CREATE POLICY '.$table.'_tenant_isolation ON '.$table.' USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            if ($table === 'lesson_series') {
                DB::statement('ALTER TABLE lessons DROP COLUMN series_id');
            }
            DB::statement("DROP TABLE IF EXISTS {$table}");
        }
        DB::statement('ALTER TABLE organizations DROP COLUMN longitude, DROP COLUMN latitude');
        DB::statement('ALTER TABLE students DROP COLUMN review_reminder_opt_in');
        DB::statement('ALTER TABLE guardian_links DROP COLUMN notify_deadlines');
        DB::statement('ALTER TABLE student_deadlines DROP COLUMN guardian_notified_at, DROP COLUMN exam_id');
    }
};
