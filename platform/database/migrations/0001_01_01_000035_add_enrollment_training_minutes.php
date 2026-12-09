<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', fn (Blueprint $table) => $table->integer('training_minutes')->nullable());
        DB::statement('ALTER TABLE enrollments ADD CONSTRAINT enrollments_training_minutes_check CHECK (training_minutes >= 0)');
    }

    public function down(): void
    {
        Schema::table('enrollments', fn (Blueprint $table) => $table->dropColumn('training_minutes'));
    }
};
