<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Rezimi vjezbe (ispit s mjerenjem vremena i pragom, vjezba po oblasti, nasumicno, greske), objavljivanje/skidanje pitanja
// i serije uvoza. Izvor se ne prikazuje javno: kolone source_url i source_checked_on se uklanjaju (odluka vlasnika).
// `legal_review` je interna oznaka za filtriranje; skidanje pitanja (`is_published = false`) je reverzibilno i nikad ne brise podatke.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement('ALTER TABLE question_banks DROP COLUMN IF EXISTS source_url, DROP COLUMN IF EXISTS source_checked_on');
        DB::statement('ALTER TABLE question_banks
            ADD COLUMN exam_question_count smallint NOT NULL DEFAULT 20 CHECK (exam_question_count BETWEEN 5 AND 100),
            ADD COLUMN exam_minutes smallint NOT NULL DEFAULT 50 CHECK (exam_minutes BETWEEN 1 AND 180),
            ADD COLUMN pass_percent smallint NOT NULL DEFAULT 90 CHECK (pass_percent BETWEEN 50 AND 100),
            ADD COLUMN version integer NOT NULL DEFAULT 1 CHECK (version >= 1)');

        DB::statement('CREATE TABLE question_import_batches (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            question_bank_id uuid NOT NULL REFERENCES question_banks(id),
            label varchar(120) NOT NULL,
            rows_imported integer NOT NULL CHECK (rows_imported >= 0),
            created_by uuid REFERENCES users(id),
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, id)
        )');
        DB::statement('ALTER TABLE question_import_batches ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE question_import_batches FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY question_import_batches_tenant_isolation ON question_import_batches USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');

        DB::statement("ALTER TABLE questions
            ADD COLUMN image varchar(120) CHECK (image IS NULL OR image ~ '^[a-z0-9][a-z0-9_-]*\\.(svg|png)$'),
            ADD COLUMN is_published boolean NOT NULL DEFAULT true,
            ADD COLUMN legal_review boolean NOT NULL DEFAULT false,
            ADD COLUMN import_batch_id uuid REFERENCES question_import_batches(id),
            ADD COLUMN unpublished_at timestamptz");
        DB::statement('CREATE INDEX questions_bank_published ON questions (organization_id, question_bank_id) WHERE is_published');

        DB::statement("ALTER TABLE test_attempts
            ADD COLUMN mode varchar(10) NOT NULL DEFAULT 'exam' CHECK (mode IN ('exam', 'practice', 'random', 'mistakes')),
            ADD COLUMN time_limit_seconds integer CHECK (time_limit_seconds IS NULL OR time_limit_seconds > 0),
            ADD COLUMN pass_percent smallint CHECK (pass_percent IS NULL OR pass_percent BETWEEN 1 AND 100),
            ADD COLUMN passed boolean,
            ADD COLUMN timed_out boolean NOT NULL DEFAULT false,
            ADD COLUMN area_filter varchar(255)");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE test_attempts DROP COLUMN mode, DROP COLUMN time_limit_seconds, DROP COLUMN pass_percent, DROP COLUMN passed, DROP COLUMN timed_out, DROP COLUMN area_filter');
        DB::statement('DROP INDEX IF EXISTS questions_bank_published');
        DB::statement('ALTER TABLE questions DROP COLUMN image, DROP COLUMN is_published, DROP COLUMN legal_review, DROP COLUMN import_batch_id, DROP COLUMN unpublished_at');
        DB::statement('DROP TABLE IF EXISTS question_import_batches');
        DB::statement('ALTER TABLE question_banks DROP COLUMN exam_question_count, DROP COLUMN exam_minutes, DROP COLUMN pass_percent, DROP COLUMN version');
        DB::statement('ALTER TABLE question_banks ADD COLUMN source_url text, ADD COLUMN source_checked_on date');
    }
};
