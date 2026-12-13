<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Modul za ucenje (teorija): kursevi po kategoriji, poglavlja, teme (lekcije) sa blokovima sadrzaja, verzije, napredak i obavezne teme.
// organization_id = NULL je globalni pocetni paket platforme: vidljiv svim skolama SAMO u statusu 'published', mijenja ga samo platforma
// (autoskola.platform_operations). Sve tabele: RLS + FORCE RLS. Objava traga o stručnom pregledu (CHECK), kao i kod pitanja.
return new class extends Migration
{
    private const string ORG = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    private const string PLATFORM = "current_setting('autoskola.platform_operations', true) = 'enabled'";

    private const string STATUSES = "('draft', 'awaiting_review', 'reviewed', 'published', 'archived')";

    public function up(): void
    {
        foreach (['learning_courses', 'learning_lessons'] as $table) {
            // Zajednicka sema statusa: nacrt -> ceka strucni pregled -> strucno pregledano -> objavljeno (+ arhivirano).
            $extra = $table === 'learning_courses'
                ? 'category varchar(10) NOT NULL, title varchar(200) NOT NULL, summary text,'
                : "course_id uuid NOT NULL REFERENCES learning_courses(id) ON DELETE CASCADE,
                   chapter_id uuid,
                   title varchar(200) NOT NULL, summary text,
                   estimated_minutes smallint CHECK (estimated_minutes BETWEEN 1 AND 240),
                   blocks jsonb NOT NULL DEFAULT '[]',
                   question_areas jsonb NOT NULL DEFAULT '[]',
                   prerequisite_ids jsonb NOT NULL DEFAULT '[]',
                   simulator_scenario varchar(60),
                   review_note text,";
            DB::statement("CREATE TABLE {$table} (
                id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
                organization_id uuid REFERENCES organizations(id),
                slug varchar(80) NOT NULL,
                {$extra}
                translations jsonb NOT NULL DEFAULT '{}',
                sort_order integer NOT NULL DEFAULT 0,
                status varchar(20) NOT NULL DEFAULT 'draft' CHECK (status IN ".self::STATUSES."),
                version integer NOT NULL DEFAULT 1 CHECK (version >= 1),
                reviewed_by uuid REFERENCES users(id),
                reviewed_at timestamptz,
                published_at timestamptz,
                created_by uuid REFERENCES users(id),
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT {$table}_reviewed_before_publish CHECK (status NOT IN ('reviewed', 'published') OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))
            )");
            DB::statement("CREATE UNIQUE INDEX {$table}_slug ON {$table} (coalesce(organization_id, '00000000-0000-0000-0000-000000000000'::uuid), slug)");
            DB::statement("CREATE INDEX {$table}_org_status ON {$table} (organization_id, status)");
        }
        DB::statement('CREATE INDEX learning_courses_category ON learning_courses (category, sort_order)');

        DB::statement('CREATE TABLE learning_chapters (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid REFERENCES organizations(id),
            course_id uuid NOT NULL REFERENCES learning_courses(id) ON DELETE CASCADE,
            slug varchar(80) NOT NULL,
            title varchar(200) NOT NULL,
            summary text,
            translations jsonb NOT NULL DEFAULT \'{}\',
            sort_order integer NOT NULL DEFAULT 0,
            created_at timestamptz NOT NULL DEFAULT now(),
            updated_at timestamptz NOT NULL DEFAULT now()
        )');
        DB::statement('CREATE UNIQUE INDEX learning_chapters_slug ON learning_chapters (course_id, slug)');
        DB::statement('ALTER TABLE learning_lessons ADD CONSTRAINT learning_lessons_chapter_fk FOREIGN KEY (chapter_id) REFERENCES learning_chapters(id) ON DELETE SET NULL');
        DB::statement('CREATE INDEX learning_lessons_course ON learning_lessons (course_id, sort_order)');

        // Istorija verzija teme: snimak se pise pri svakoj izmjeni sadrzaja (verzija raste, status se vraca na nacrt).
        DB::statement('CREATE TABLE learning_lesson_revisions (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid REFERENCES organizations(id),
            lesson_id uuid NOT NULL REFERENCES learning_lessons(id) ON DELETE CASCADE,
            version integer NOT NULL,
            title varchar(200) NOT NULL,
            blocks jsonb NOT NULL DEFAULT \'[]\',
            status varchar(20) NOT NULL,
            changed_by uuid REFERENCES users(id),
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (lesson_id, version)
        )');

        // Napredak polaznika: samo vlastiti redovi (RLS po skoli, a polaznik se ogranicava u aplikaciji i API-ju).
        DB::statement('CREATE TABLE learning_progress (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            lesson_id uuid NOT NULL REFERENCES learning_lessons(id) ON DELETE CASCADE,
            lesson_version integer NOT NULL DEFAULT 1,
            started_at timestamptz NOT NULL DEFAULT now(),
            last_opened_at timestamptz NOT NULL DEFAULT now(),
            read_at timestamptz,
            quiz_attempts integer NOT NULL DEFAULT 0 CHECK (quiz_attempts >= 0),
            quiz_best_percent smallint CHECK (quiz_best_percent BETWEEN 0 AND 100),
            quiz_passed_at timestamptz,
            UNIQUE (organization_id, student_id, lesson_id)
        )');
        DB::statement('CREATE INDEX learning_progress_student ON learning_progress (organization_id, student_id, last_opened_at DESC)');

        // Obavezne teme koje skola dodjeljuje polazniku.
        DB::statement('CREATE TABLE learning_assignments (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            lesson_id uuid NOT NULL REFERENCES learning_lessons(id) ON DELETE CASCADE,
            assigned_by uuid REFERENCES users(id),
            due_on date,
            note varchar(200),
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, student_id, lesson_id)
        )');
        DB::statement('CREATE INDEX learning_assignments_student ON learning_assignments (organization_id, student_id)');

        DB::statement('ALTER TABLE test_attempts ADD COLUMN learning_lesson_id uuid REFERENCES learning_lessons(id) ON DELETE SET NULL');

        $own = self::ORG;
        $platform = self::PLATFORM;
        // Globalni paket: citljiv svima samo kad je objavljen; pisanje i nacrti samo uz platformsku oznaku. Skolski redovi samo svojoj skoli.
        foreach (['learning_courses', 'learning_lessons'] as $table) {
            $this->protect($table, "{$own} OR {$platform} OR (organization_id IS NULL AND status = 'published')", "{$own} OR {$platform}");
        }
        $this->protect(
            'learning_chapters',
            "{$own} OR {$platform} OR (organization_id IS NULL AND EXISTS (SELECT 1 FROM learning_courses c WHERE c.id = course_id AND c.status = 'published'))",
            "{$own} OR {$platform}",
        );
        $this->protect('learning_lesson_revisions', "{$own} OR {$platform}", "{$own} OR {$platform}");
        $this->protect('learning_progress', $own, $own);
        $this->protect('learning_assignments', $own, $own);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE test_attempts DROP COLUMN learning_lesson_id');
        foreach (['learning_assignments', 'learning_progress', 'learning_lesson_revisions', 'learning_lessons', 'learning_chapters', 'learning_courses'] as $table) {
            DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
        }
    }

    private function protect(string $table, string $using, string $check): void
    {
        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        DB::statement("CREATE POLICY {$table}_scope ON {$table} USING ({$using}) WITH CHECK ({$check})");
    }
};
