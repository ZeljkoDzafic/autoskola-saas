<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Simulator\ScenarioCatalog;
use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

/** Svaka nova tabela simulatora i voznje: RLS + FORCE RLS i izolacija pod ogranicenom ulogom (fail-closed bez konteksta skole). */
final class SimulatorIsolationTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private const array TABLES = ['simulator_scenarios', 'simulator_scenario_versions', 'simulator_assignments', 'simulator_sessions', 'simulator_violations', 'driving_sessions', 'real_exam_records'];

    /** @return array<string, string> id po tabeli */
    private function seedSchool(): array
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        $ids = ['simulator_scenarios' => $scenario->id, 'simulator_scenario_versions' => (string) DB::table('simulator_scenario_versions')->value('id')];
        $insert = function (string $table, array $row) use (&$ids): void {
            $id = (string) Str::uuid();
            DB::table($table)->insert(['id' => $id, 'organization_id' => $this->org->id] + $row);
            $ids[$table] = $id;
        };
        $insert('simulator_assignments', ['student_id' => $student->id, 'scenario_id' => $scenario->id]);
        $insert('simulator_sessions', [
            'student_id' => $student->id, 'scenario_id' => $scenario->id, 'client_session_id' => 'iso-'.Str::random(10), 'source' => 'web', 'scenario_key' => $scenario->key, 'scenario_version' => '1.0.0',
            'ruleset_key' => 'ilustrativni-b', 'ruleset_version' => '1.0.0', 'started_at' => now(), 'duration_s' => 10, 'points' => 0, 'passed' => true, 'content_hash' => str_repeat('a', 64),
        ]);
        $insert('simulator_violations', ['session_id' => $ids['simulator_sessions'], 'type' => 'speeding', 't_s' => 1, 'points' => 3]);
        $insert('driving_sessions', ['student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'driven_on' => today(), 'duration_minutes' => 30]);
        $insert('real_exam_records', ['student_id' => $student->id, 'kind' => 'theory', 'taken_on' => today(), 'result' => 'passed']);

        return $ids;
    }

    public function test_new_tables_have_forced_rls_with_a_policy(): void
    {
        $rows = DB::select('select c.relname as name, c.relrowsecurity as rls, c.relforcerowsecurity as forced, (select count(*) from pg_policy p where p.polrelid = c.oid) as policies
            from pg_class c where c.relname = any(?)', ['{'.implode(',', self::TABLES).'}']);

        $this->assertCount(count(self::TABLES), $rows);
        foreach ($rows as $row) {
            $this->assertTrue($row->rls && $row->forced && (int) $row->policies >= 1, $row->name);
        }
    }

    public function test_every_new_table_is_isolated_and_fail_closed(): void
    {
        $mine = $this->seedSchool();
        $mineOrg = $this->org->id;
        $other = Organization::factory()->create();

        $result = $this->asRestrictedRole(function () use ($mineOrg, $other): array {
            $out = ['none' => [], 'foreign' => [], 'own' => []];
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            foreach (self::TABLES as $t) {
                $out['none'][$t] = DB::table($t)->count();
            }
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            foreach (self::TABLES as $t) {
                $out['foreign'][$t] = DB::table($t)->count();
            }
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mineOrg]);
            foreach (self::TABLES as $t) {
                $out['own'][$t] = DB::table($t)->count();
            }

            return $out;
        });

        foreach (self::TABLES as $t) {
            // Katalog skole: 13 scenarija (po jedan red po kljucu) i 1 starije prihvatljivo izdanje (001 v0); ostale tabele po jedan red.
            $own = ['simulator_scenarios' => 13, 'simulator_scenario_versions' => 1][$t] ?? 1;
            $this->assertSame([0, 0, $own], [$result['none'][$t], $result['foreign'][$t], $result['own'][$t]], $t);
        }
        $this->assertCount(7, $mine);
    }

    public function test_foreign_school_cannot_write_rows_for_another_school(): void
    {
        $this->seedSchool();
        $mineOrg = $this->org->id;
        $other = Organization::factory()->create();
        $student = DB::table('students')->where('organization_id', $mineOrg)->value('id');

        $this->expectException(QueryException::class);
        $this->asRestrictedRole(function () use ($other, $mineOrg, $student): void {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            DB::table('driving_sessions')->insert(['organization_id' => $mineOrg, 'student_id' => $student, 'driven_on' => today(), 'duration_minutes' => 5]);
        });
    }
}
