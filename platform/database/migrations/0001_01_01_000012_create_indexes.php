<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// db/schema.sql sekcija 12 "Indeksi".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX idx_locations_org ON locations(organization_id)');
        DB::statement('CREATE INDEX idx_instructors_org ON instructors(organization_id)');
        DB::statement('CREATE INDEX idx_instructors_location ON instructors(location_id)');
        DB::statement('CREATE INDEX idx_vehicles_org ON vehicles(organization_id)');
        DB::statement('CREATE INDEX idx_vehicles_location ON vehicles(location_id)');
        DB::statement('CREATE INDEX idx_students_org ON students(organization_id)');
        DB::statement('CREATE INDEX idx_enrollments_org ON enrollments(organization_id)');
        DB::statement('CREATE INDEX idx_enrollments_student ON enrollments(student_id)');
        DB::statement('CREATE INDEX idx_lessons_org ON lessons(organization_id)');
        DB::statement('CREATE INDEX idx_lessons_enrollment ON lessons(enrollment_id)');
        DB::statement('CREATE INDEX idx_lessons_instructor ON lessons(instructor_id)');
        DB::statement('CREATE INDEX idx_lessons_vehicle ON lessons(vehicle_id)');
        DB::statement('CREATE INDEX idx_exams_org ON exams(organization_id)');
        DB::statement('CREATE INDEX idx_exams_enrollment ON exams(enrollment_id)');
        DB::statement('CREATE INDEX idx_exams_student ON exams(student_id)');
        DB::statement('CREATE INDEX idx_exams_instructor ON exams(instructor_id)');
        DB::statement('CREATE INDEX idx_exams_vehicle ON exams(vehicle_id)');
        DB::statement('CREATE INDEX idx_invoices_org ON invoices(organization_id)');
        DB::statement('CREATE INDEX idx_invoices_student ON invoices(student_id)');
        DB::statement('CREATE INDEX idx_payments_org ON payments(organization_id)');
        DB::statement('CREATE INDEX idx_payments_invoice ON payments(invoice_id)');
    }

    public function down(): void
    {
        // Indeksi se brisu zajedno sa tabelama.
    }
};
