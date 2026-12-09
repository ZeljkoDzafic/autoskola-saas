<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('simulator_licenses', function (Blueprint $table): void {
            $table->timestampTz('last_denied_at')->nullable();
            $table->string('last_denial_code', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('simulator_licenses', fn (Blueprint $table) => $table->dropColumn(['last_denied_at', 'last_denial_code']));
    }
};
