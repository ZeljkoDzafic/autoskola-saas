<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Samozakazivanje termina voznje: pravila skole, raspolozivost instruktora, lista cekanja i
// tvrda zastita od preklapanja (exclusion constraint) kao posljednja linija iza advisory lock-a.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement('CREATE TABLE booking_settings (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL UNIQUE REFERENCES organizations(id),
            self_booking_enabled boolean NOT NULL DEFAULT false,
            requires_approval boolean NOT NULL DEFAULT false,
            min_notice_minutes integer NOT NULL DEFAULT 720 CHECK (min_notice_minutes >= 0),
            horizon_days smallint NOT NULL DEFAULT 30 CHECK (horizon_days BETWEEN 1 AND 365),
            cancel_notice_hours smallint NOT NULL DEFAULT 24 CHECK (cancel_notice_hours >= 0),
            max_active_per_student smallint NOT NULL DEFAULT 3 CHECK (max_active_per_student >= 1),
            slot_minutes smallint NOT NULL DEFAULT 60 CHECK (slot_minutes BETWEEN 15 AND 240),
            waitlist_enabled boolean NOT NULL DEFAULT true,
            created_at timestamptz NOT NULL DEFAULT now()
        )');

        DB::statement('CREATE TABLE instructor_availabilities (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            instructor_id uuid NOT NULL REFERENCES instructors(id) ON DELETE CASCADE,
            weekday smallint NOT NULL CHECK (weekday BETWEEN 1 AND 7),
            starts_time time NOT NULL,
            ends_time time NOT NULL,
            created_at timestamptz NOT NULL DEFAULT now(),
            CHECK (starts_time < ends_time)
        )');
        DB::statement('CREATE INDEX instructor_availabilities_lookup ON instructor_availabilities (organization_id, instructor_id, weekday)');

        DB::statement("CREATE TABLE lesson_waitlist (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            enrollment_id uuid NOT NULL REFERENCES enrollments(id) ON DELETE CASCADE,
            student_id uuid NOT NULL REFERENCES students(id),
            instructor_id uuid REFERENCES instructors(id) ON DELETE CASCADE,
            window_from timestamptz NOT NULL,
            window_to timestamptz NOT NULL,
            status varchar(12) NOT NULL DEFAULT 'waiting' CHECK (status IN ('waiting', 'notified', 'fulfilled', 'cancelled')),
            notified_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now(),
            CHECK (window_from < window_to)
        )");
        DB::statement('CREATE INDEX lesson_waitlist_lookup ON lesson_waitlist (organization_id, status, window_from)');

        foreach (['booking_settings', 'instructor_availabilities', 'lesson_waitlist'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement('CREATE POLICY '.$table.'_tenant_isolation ON '.$table.' USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        }

        DB::statement("ALTER TABLE lessons
            ADD COLUMN booked_via varchar(10) NOT NULL DEFAULT 'staff' CHECK (booked_via IN ('staff', 'student')),
            ADD COLUMN cancelled_at timestamptz,
            ADD COLUMN cancelled_by uuid REFERENCES users(id) ON DELETE SET NULL,
            ADD COLUMN cancel_reason varchar(200)");
        DB::statement('ALTER TABLE lessons DROP CONSTRAINT IF EXISTS lessons_lesson_status_check');
        DB::statement("ALTER TABLE lessons ADD CONSTRAINT lessons_lesson_status_check
            CHECK (lesson_status IN ('scheduled','in_progress','completed','cancelled','no_show','pending_approval'))");

        // Backstop: instruktor i vozilo se ne mogu preklopiti ni pri trci dva zahtjeva (otkazani termini izuzeti).
        DB::statement("ALTER TABLE lessons ADD CONSTRAINT lessons_instructor_no_overlap
            EXCLUDE USING gist (instructor_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (lesson_status <> 'cancelled')");
        DB::statement("ALTER TABLE lessons ADD CONSTRAINT lessons_vehicle_no_overlap
            EXCLUDE USING gist (vehicle_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (lesson_status <> 'cancelled')");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE lessons DROP CONSTRAINT IF EXISTS lessons_vehicle_no_overlap');
        DB::statement('ALTER TABLE lessons DROP CONSTRAINT IF EXISTS lessons_instructor_no_overlap');
        DB::statement("UPDATE lessons SET lesson_status = 'scheduled' WHERE lesson_status = 'pending_approval'");
        DB::statement('ALTER TABLE lessons DROP CONSTRAINT IF EXISTS lessons_lesson_status_check');
        DB::statement("ALTER TABLE lessons ADD CONSTRAINT lessons_lesson_status_check CHECK (lesson_status IN ('scheduled','in_progress','completed','cancelled','no_show'))");
        DB::statement('ALTER TABLE lessons DROP COLUMN cancel_reason, DROP COLUMN cancelled_by, DROP COLUMN cancelled_at, DROP COLUMN booked_via');
        DB::statement('DROP TABLE IF EXISTS lesson_waitlist');
        DB::statement('DROP TABLE IF EXISTS instructor_availabilities');
        DB::statement('DROP TABLE IF EXISTS booking_settings');
    }
};
