<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Test DB korisnik je superuser i zaobilazi RLS; za stvarnu provjeru izolacije izvrsava se kod pod
 * ogranicenom ulogom (bez BYPASSRLS) kojoj RLS politike vrijede.
 */
trait ProbesRls
{
    /** @template T @param callable(): T $work @return T */
    protected function asRestrictedRole(callable $work): mixed
    {
        DB::unprepared("DO \$\$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rls_probe') THEN CREATE ROLE rls_probe NOLOGIN; END IF; END \$\$");
        DB::unprepared('GRANT USAGE ON SCHEMA public TO rls_probe; GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO rls_probe');
        DB::unprepared('SET ROLE rls_probe');
        try {
            return $work();
        } finally {
            DB::unprepared('RESET ROLE');
        }
    }
}
