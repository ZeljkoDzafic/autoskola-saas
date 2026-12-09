<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instructors', function (Blueprint $table): void {
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->date('license_expires_on')->nullable();
            $table->date('hired_on')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->char('currency', 3)->nullable();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::table('lessons', function (Blueprint $table): void {
            $table->string('attendance_status', 20)->default('pending');
            $table->timestampTz('attendance_recorded_at')->nullable();
            $table->foreignUuid('attendance_recorded_by')->nullable()->constrained('users')->nullOnDelete();
        });
        DB::statement("ALTER TABLE lessons ADD CONSTRAINT lessons_attendance_status_check CHECK (attendance_status IN ('pending', 'present', 'absent', 'excused'))");
        DB::statement("UPDATE lessons SET attendance_status = 'absent' WHERE lesson_status = 'no_show'");
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('attendance_recorded_by');
            $table->dropColumn(['attendance_status', 'attendance_recorded_at']);
        });

        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn(['currency', 'description', 'notes']));
        Schema::table('instructors', fn (Blueprint $table) => $table->dropColumn(['email', 'phone', 'license_expires_on', 'hired_on', 'notes']));
    }
};
