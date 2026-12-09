<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table): void {
            $table->timestampTz('reminder_sent_for')->nullable();
            $table->index(['organization_id', 'lesson_status', 'starts_at'], 'idx_lessons_reminder_window');
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table): void {
            $table->dropIndex('idx_lessons_reminder_window');
            $table->dropColumn('reminder_sent_for');
        });
    }
};
