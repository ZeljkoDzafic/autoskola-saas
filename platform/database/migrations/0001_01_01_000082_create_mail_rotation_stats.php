<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Durable, aggregate-only send statistics of the mail rotation: one counter row per provider /
 * UTC hour / message class / outcome. Never recipients, subjects or content. Global table (no organization_id, so no RLS policy). The application DB role (not the owner) needs
 * SELECT, INSERT, UPDATE, DELETE on it, granted before release like for every new table (docs/DEPLOYMENT.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_rotation_stats', function (Blueprint $table) {
            // uuid like the rest of this schema (no sequence, so the app role needs only table grants).
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('provider', 40);
            $table->timestampTz('bucket_hour');
            $table->string('priority', 16);
            $table->string('outcome', 40);
            $table->unsignedInteger('count')->default(0);
            $table->unsignedBigInteger('duration_ms_total')->default(0);
            $table->timestampsTz();

            $table->unique(['provider', 'bucket_hour', 'priority', 'outcome'], 'mail_rotation_stats_unique');
            $table->index('bucket_hour');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_rotation_stats');
    }
};
