<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Location;
use App\Models\Organization;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

/**
 * Svaka tabela s organization_id mora imati RLS i politiku. Sve moraju imati i FORCE RLS (T-29, bez liste izuzetaka).
 */
final class TenantTablesRlsTest extends DatabaseTestCase
{
    use ProbesRls;

    /** Tabele bez RLS po dizajnu (clanstva se citaju prije tenant konteksta; audit je append-only i ima trigger). */
    private const array NO_RLS_BY_DESIGN = ['organization_memberships'];

    public function test_every_tenant_table_has_row_level_security_and_a_policy(): void
    {
        $rows = DB::select("select c.relname as name, c.relrowsecurity as rls, c.relforcerowsecurity as forced,
                (select count(*) from pg_policy p where p.polrelid = c.oid) as policies
            from pg_class c join pg_namespace n on n.oid = c.relnamespace and n.nspname = 'public'
            where c.relkind = 'r' and exists (select 1 from information_schema.columns col
                where col.table_schema = 'public' and col.table_name = c.relname and col.column_name = 'organization_id')");

        $this->assertNotEmpty($rows);
        $problems = [];
        foreach ($rows as $row) {
            if (in_array($row->name, self::NO_RLS_BY_DESIGN, true)) {
                continue;
            }
            if (! $row->rls || (int) $row->policies < 1) {
                $problems[] = $row->name.': missing RLS or policy';
            } elseif (! $row->forced) {
                $problems[] = $row->name.': missing FORCE ROW LEVEL SECURITY';
            }
        }

        $this->assertSame([], $problems);
    }

    public function test_legacy_tables_are_fail_closed_and_isolated_under_a_restricted_role(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();
        foreach ([$a, $b] as $org) {
            $this->selectOrganization($org->id);
            Location::create(['organization_id' => $org->id, 'name' => 'Centar']);
            Student::factory()->create(['organization_id' => $org->id]);
        }

        [$none, $own] = $this->asRestrictedRole(function () use ($a): array {
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            $none = [DB::table('students')->count(), DB::table('locations')->count()];
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $a->id]);
            $own = [DB::table('students')->pluck('organization_id')->all(), DB::table('locations')->pluck('organization_id')->all()];

            return [$none, $own];
        });

        $this->assertSame([0, 0], $none);
        $this->assertSame([[$a->id], [$a->id]], $own);
    }
}
