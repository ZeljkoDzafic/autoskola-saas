<?php

declare(strict_types=1);

namespace Tests;

use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || ! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new RuntimeException('Database tests require a dedicated database ending in _test.');
        }
    }

    protected function selectOrganization(string $organizationId): void
    {
        app(TenantContext::class)->set($organizationId);
        app(SetsPostgresTenantVariable::class)->set($organizationId);
    }
}
