<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Database\Seeders\DemoShowcaseSeeder;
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

        $this->assertSame(3, DB::table('users')->whereIn('email', ['admin@vozacka.test', 'osoblje@vozacka.test', 'polaznik@vozacka.test'])->count());
        $this->assertSame(1, DB::table('organizations')->where('id', DemoSeeder::DEMO_ORGANIZATION)->count());
    }

    public function test_showcase_seeder_adds_published_learning_copy_simulator_sessions_and_deadlines_idempotently(): void
    {
        config(['security.demo_seed_enabled' => true]);
        $this->seed(DemoSeeder::class);
        $this->seed(DemoShowcaseSeeder::class);
        $this->seed(DemoShowcaseSeeder::class);

        $org = DemoSeeder::DEMO_ORGANIZATION;
        $this->assertSame(1, DB::table('learning_courses')->where('organization_id', $org)->where('status', 'published')->count());
        $this->assertGreaterThan(0, DB::table('learning_lessons')->where('organization_id', $org)->where('status', 'published')->count());
        $this->assertSame(0, DB::table('learning_lessons')->whereNull('organization_id')->where('status', 'published')->count(), 'paket platforme se vraca na cekanje pregleda');
        $this->assertSame(4, DB::table('simulator_sessions')->where('organization_id', $org)->count());
        $this->assertSame(2, DB::table('student_deadlines')->where('organization_id', $org)->count());
        $this->assertSame(1, DB::table('users')->where('email', 'instruktor@vozacka.test')->count());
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
