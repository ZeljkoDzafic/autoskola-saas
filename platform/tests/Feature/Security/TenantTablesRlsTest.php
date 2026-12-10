<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\DB;
use Tests\DatabaseTestCase;

/**
 * Svaka tabela s organization_id mora imati RLS i politiku. Tabele nastale poslije migracije 045 moraju imati i FORCE RLS.
 * Legacy tabele ispod su bez FORCE (preporuka za zaseban pregled: promjena utice na vlasnicke konekcije i seedere).
 */
final class TenantTablesRlsTest extends DatabaseTestCase
{
    private const array LEGACY_WITHOUT_FORCE = [
        'instructors', 'locations', 'students', 'enrollments', 'vehicles', 'exams', 'payments', 'simulators', 'simulator_bookings',
        'question_banks', 'questions', 'theory_classes', 'theory_class_attendees', 'question_options', 'test_attempts',
        'test_answers', 'lesson_requests', 'student_progress', 'invoices', 'lessons',
    ];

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
            } elseif (! $row->forced && ! in_array($row->name, self::LEGACY_WITHOUT_FORCE, true)) {
                $problems[] = $row->name.': missing FORCE ROW LEVEL SECURITY';
            }
        }

        $this->assertSame([], $problems);
    }
}
