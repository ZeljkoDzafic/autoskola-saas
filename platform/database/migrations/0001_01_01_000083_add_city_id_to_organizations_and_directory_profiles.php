<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional reference to the shared geo list. The free text `city` columns stay the source of truth for existing rows;
 * `city_id` is filled by the form picker or by `php artisan geo:backfill <table>`. Nothing is dropped or rewritten.
 */
return new class extends Migration
{
    private const TABLES = ['organizations', 'directory_profiles'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('city_id')->nullable()->constrained('geo_cities')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('city_id');
            });
        }
    }
};
