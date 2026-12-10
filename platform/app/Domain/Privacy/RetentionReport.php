<?php

declare(strict_types=1);

namespace App\Domain\Privacy;

use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Retention pregled (B5): koliko je zapisa po klasi starije od preporucenog roka (config privacy.retention). Samo IZVJESTAJ: nista se ne
 * brise i ne mijenja; stvarno uklanjanje je poseban, rucno odobren proces. Klase sa legal=unconfirmed (npr. neaktivni polaznici) cekaju
 * pisani odgovor advokata. Audit je append-only i nikad nije kandidat. Rokovi su placeholderi, ne pravni savjet.
 */
final class RetentionReport
{
    public function __construct(private readonly TenantContext $tenant, private readonly SetsPostgresTenantVariable $variable) {}

    /**
     * @return array{generated_at: string, classes: array<string, array{months: int, legal: string}>, global: array<string, int>, schools: list<array{id: string, name: string, counts: array<string, int>}>}
     */
    public function build(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        /** @var array<string, array{months: int, legal: string}> $classes */
        $classes = config('privacy.retention', []);
        $cutoff = static fn (string $class): CarbonImmutable => $now->subMonths($classes[$class]['months'] ?? 12);

        $global = [
            'account_requests' => DB::table('account_requests')->where('created_at', '<', $cutoff('account_requests'))
                ->where(fn (Builder $q) => $q->whereNotNull('executed_at')->orWhereNotNull('cancelled_at')->orWhere('link_expires_at', '<', $now))->count(),
        ];

        $schools = [];
        foreach (DB::table('organizations')->orderBy('public_name')->get(['id', 'public_name']) as $school) {
            $id = is_string($school->id) ? $school->id : '';
            $schools[] = ['id' => $id, 'name' => is_string($school->public_name) ? $school->public_name : '', 'counts' => DB::transaction(fn (): array => $this->tenant->runFor($id, function () use ($id, $cutoff, $now): array {
                $this->variable->set($id);

                return [
                    'message_log' => DB::table('message_log')->where('organization_id', $id)->where('created_at', '<', $cutoff('message_log'))->count(),
                    'messaging_link_codes' => DB::table('messaging_link_codes')->where('organization_id', $id)->where('created_at', '<', $cutoff('messaging_link_codes'))
                        ->where(fn (Builder $q) => $q->whereNotNull('used_at')->orWhere('expires_at', '<', $now))->count(),
                    'guardian_links' => DB::table('guardian_links')->where('organization_id', $id)->where('expires_at', '<', $cutoff('guardian_links'))->count(),
                    'inactive_students' => $this->inactiveStudents($id, $cutoff('inactive_students')),
                ];
            }))];
        }

        return ['generated_at' => $now->toIso8601String(), 'classes' => $classes, 'global' => $global, 'schools' => $schools];
    }

    /** Polaznici bez aktivnog upisa i bez ikakve aktivnosti (termin, ispit, racun) od praga; vec anonimizovani se ne broje. */
    private function inactiveStudents(string $organizationId, CarbonImmutable $cutoff): int
    {
        return DB::table('students as s')->where('s.organization_id', $organizationId)->whereNotNull('s.email')->where('s.created_at', '<', $cutoff)
            ->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('enrollments as e')->whereColumn('e.student_id', 's.id')->where('e.status', 'active'))
            ->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('exams as x')->whereColumn('x.student_id', 's.id')->where('x.scheduled_at', '>=', $cutoff))
            ->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('lessons as l')->join('enrollments as e2', 'e2.id', '=', 'l.enrollment_id')->whereColumn('e2.student_id', 's.id')->where('l.starts_at', '>=', $cutoff))
            ->count();
    }
}
