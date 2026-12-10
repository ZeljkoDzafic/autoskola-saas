<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Javni imenik auto-škola sa rangiranjem: grad škole, ocjene polaznika (jedna po polazniku i školi) i agregatna
// statistika (kategorije, prolaznost praktičnog ispita) za imenik. Ocjene su tenant tabela sa RLS-om; objavljene
// ocjene su javne pa ih imenik čita kroz zasebnu SELECT politiku. Statistika ispita i kategorija ide kroz funkciju
// koja za svaku aktivnu školu postavi tenant kontekst i vrati samo zbirne brojeve (nikad pojedinačne redove).
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement('ALTER TABLE organizations ADD COLUMN city varchar(80)');

        DB::statement("CREATE TABLE school_reviews (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            student_id uuid NOT NULL REFERENCES students(id),
            user_id uuid NOT NULL REFERENCES users(id),
            rating smallint NOT NULL CHECK (rating BETWEEN 1 AND 5),
            body text CHECK (body IS NULL OR char_length(body) <= 1000),
            status varchar(10) NOT NULL DEFAULT 'published' CHECK (status IN ('published', 'hidden')),
            created_at timestamptz NOT NULL DEFAULT now(),
            updated_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, student_id)
        )");
        DB::statement('CREATE INDEX school_reviews_published ON school_reviews (organization_id, created_at DESC) WHERE status = \'published\'');
        DB::statement('ALTER TABLE school_reviews ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE school_reviews FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY school_reviews_tenant_isolation ON school_reviews USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        DB::statement("CREATE POLICY school_reviews_public_read ON school_reviews FOR SELECT USING (status = 'published')");

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION public_school_stats() RETURNS TABLE (organization_id uuid, categories text[], exams_passed integer, exams_failed integer)
            LANGUAGE plpgsql AS $$
            DECLARE
                previous text := current_setting('autoskola.organization_id', true);
                school record;
            BEGIN
                FOR school IN SELECT o.id FROM organizations o WHERE o.status = 'active' LOOP
                    PERFORM set_config('autoskola.organization_id', school.id::text, true);
                    RETURN QUERY SELECT school.id,
                        COALESCE((SELECT array_agg(DISTINCT e.category ORDER BY e.category) FROM enrollments e WHERE e.organization_id = school.id), '{}'),
                        (SELECT count(*)::integer FROM exams x WHERE x.organization_id = school.id AND x.exam_type = 'practical' AND x.exam_status = 'passed'
                            AND COALESCE(x.taken_at, x.scheduled_at) >= now() - interval '365 days'),
                        (SELECT count(*)::integer FROM exams x WHERE x.organization_id = school.id AND x.exam_type = 'practical' AND x.exam_status = 'failed'
                            AND COALESCE(x.taken_at, x.scheduled_at) >= now() - interval '365 days');
                END LOOP;
                PERFORM set_config('autoskola.organization_id', COALESCE(previous, ''), true);
            END;
            $$
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS public_school_stats()');
        DB::statement('DROP TABLE IF EXISTS school_reviews');
        DB::statement('ALTER TABLE organizations DROP COLUMN IF EXISTS city');
    }
};
