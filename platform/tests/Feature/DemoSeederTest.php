<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\DatabaseTestCase;

final class DemoSeederTest extends DatabaseTestCase
{
    public function test_seeder_refuses_to_run_in_production_like_environment_by_default(): void
    {
        config(['security.demo_seed_enabled' => false]);

        $this->expectException(RuntimeException::class);

        $this->seed(DemoSeeder::class);
    }

    public function test_seeder_runs_on_staging_when_explicitly_enabled(): void
    {
        config(['security.demo_seed_enabled' => true]);

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(3, DB::table('users')->whereIn('email', ['admin@autoskola.test', 'osoblje@autoskola.test', 'polaznik@autoskola.test'])->count());
        $this->assertSame(1, DB::table('organizations')->where('id', DemoSeeder::DEMO_ORGANIZATION)->count());
    }

    public function test_seeder_refuses_database_with_real_schools_even_when_enabled(): void
    {
        config(['security.demo_seed_enabled' => true]);
        DB::table('organizations')->insert([
            'id' => 'a0000000-0000-4000-8000-000000000001', 'legal_name' => 'Prava Autoskola', 'public_name' => 'Prava Autoskola',
            'country_code' => 'BA', 'status' => 'active',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('other than the demo school');

        $this->seed(DemoSeeder::class);
    }
}
