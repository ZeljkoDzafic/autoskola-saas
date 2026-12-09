<?php

declare(strict_types=1);

namespace Tests\Feature\Production;

use Tests\DatabaseTestCase;

/**
 * Test okruzenje je namjerno okruzenje u kojem gate mora PASTI: APP_ENV=testing, CACHE_STORE=array,
 * QUEUE_CONNECTION=sync, a DB korisnik je superuser (POSTGRES_USER). Gate koji bi ovdje prosao ne
 * bi provjeravao nista.
 */
final class DeployCheckTest extends DatabaseTestCase
{
    public function test_gate_fails_in_the_test_environment(): void
    {
        $this->artisan('deploy:check')
            ->expectsOutputToContain('NIJE superuser')
            ->expectsOutputToContain('APP_ENV je production')
            ->assertFailed();
    }

    public function test_gate_sees_rls_on_tenant_tables_and_disabled_fiscalization(): void
    {
        $this->artisan('deploy:check')
            ->expectsOutputToContain('students: RLS ENABLE')
            ->expectsOutputToContain('price_items: RLS ENABLE')
            ->expectsOutputToContain('fiskalizacija iskljucena')
            ->assertFailed();
    }
}
