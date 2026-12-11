<?php

declare(strict_types=1);

namespace Tests\Feature\Production;

use Illuminate\Support\Facades\DB;
use Tests\DatabaseTestCase;

/**
 * T702 (provjera odstupanja snimka sheme): `db/schema.sql` se mijenja zajedno s migracijama (AGENTS.md pravilo 3).
 * Provjera je namjerno gruba (tabele i kolone, ne tipovi), ali hvata zaboravljenu tabelu ili kolonu.
 */
final class SchemaSnapshotTest extends DatabaseTestCase
{
    /** Laravel/Sanctum/framework pomocne tabele koje snimak ne opisuje. */
    private const array FRAMEWORK_TABLES = ['migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'password_reset_tokens', 'notifications', 'personal_access_tokens', 'pulse_aggregates', 'pulse_entries', 'pulse_values'];

    public function test_every_table_and_column_in_the_database_is_described_in_schema_sql(): void
    {
        $sql = (string) file_get_contents(base_path('db/schema.sql'));
        $missing = [];

        $tables = DB::select("select table_name from information_schema.tables where table_schema = 'public' and table_type = 'BASE TABLE' order by 1");
        foreach ($tables as $table) {
            $name = (string) $table->table_name;
            if (in_array($name, self::FRAMEWORK_TABLES, true)) {
                continue;
            }
            if (preg_match('/CREATE TABLE (IF NOT EXISTS )?'.preg_quote($name, '/').'\b/i', $sql) !== 1) {
                $missing[] = $name;

                continue;
            }
            foreach (DB::select('select column_name from information_schema.columns where table_schema = ? and table_name = ?', ['public', $name]) as $column) {
                if (preg_match('/\b'.preg_quote((string) $column->column_name, '/').'\b/', $sql) !== 1) {
                    $missing[] = $name.'.'.$column->column_name;
                }
            }
        }

        $this->assertSame([], $missing, 'db/schema.sql is behind the migrations');
    }
}
