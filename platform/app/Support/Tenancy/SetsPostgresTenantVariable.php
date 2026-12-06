<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Postavlja PostgreSQL sesijsku promjenljivu `autoskola.organization_id` koju RLS politike
 * citaju:
 *
 *   current_setting('autoskola.organization_id', true)::uuid
 *
 * Koristimo `SELECT set_config(name, value, is_local)` umjesto doslovnog
 * `SET LOCAL "autoskola.organization_id" = ?` jer PostgreSQL SET naredba ne prihvaca bind
 * parametre — set_config sa is_local=true je funkcionalno identican SET LOCAL (vazi samo do
 * kraja tekuce transakcije) uz bezbjedno parametrizovano prosljedjivanje vrijednosti.
 *
 * Kontrakt: mora se pozvati na pocetku SVAKE tenant transakcije (HTTP middleware, queue job).
 */
final class SetsPostgresTenantVariable
{
    public function __construct(private readonly string $connection = 'pgsql') {}

    public function set(string $organizationId): void
    {
        DB::connection($this->connection)->statement(
            'SELECT set_config(?, ?, true)',
            ['autoskola.organization_id', $organizationId],
        );
    }
}
