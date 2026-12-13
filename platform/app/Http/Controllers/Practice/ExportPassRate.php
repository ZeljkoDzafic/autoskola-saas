<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Domain\Reports\PassRateReport;
use App\Models\Exam;
use App\Models\User;
use App\Support\Authorization\InstructorScope;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportPassRate
{
    public function __invoke(Request $request, PassRateReport $report): StreamedResponse
    {
        Gate::authorize('viewAny', Exam::class);
        $data = $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $orgId = app(TenantContext::class)->id();
        $user = $request->user();
        abort_unless($user instanceof User && $orgId !== null, 403);
        $fromText = Cast::str($data['from']);
        $toText = Cast::str($data['to']);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $fromText);
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $toText);
        abort_if($from === null || $to === null, 422);
        $own = InstructorScope::restricted($user) ? (InstructorScope::instructorId($user) ?? '00000000-0000-0000-0000-000000000000') : null;
        $result = $report->build($orgId, $from, $to, $own);

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $user->id, 'acting_organization_id' => $orgId, 'action' => 'reports.pass_rate_exported',
            'resource_type' => 'report', 'context' => json_encode($data, JSON_THROW_ON_ERROR),
        ]);

        return response()->streamDownload(function () use ($result): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            /** @param list<array<string, mixed>> $rows */
            $section = function (string $title, array $rows, bool $label = false) use ($out): void {
                fputcsv($out, [$title], escape: '');
                fputcsv($out, array_filter([__('passreport.group'), $label ? __('passreport.label') : null, __('passreport.passed'), __('passreport.failed'), __('passreport.rate')], fn ($v) => $v !== null), escape: '');
                foreach ($rows as $r) {
                    fputcsv($out, array_filter([$this->cell($r['key']), $label ? $this->cell($r['label']) : null, $r['passed'], $r['failed'], $r['rate'] === null ? '' : $r['rate']], fn ($v, $k) => ! ($v === null && $k === 1), ARRAY_FILTER_USE_BOTH), escape: '');
                }
                fputcsv($out, [], escape: '');
            };
            $section(__('passreport.by_type'), $result['by_type']);
            $section(__('passreport.by_category'), $result['by_category']);
            $section(__('passreport.by_instructor'), $result['by_instructor'], true);
            $section(__('passreport.trend'), $result['trend']);
            fputcsv($out, [__('passreport.no_shows'), __('passreport.exams').': '.$result['no_shows']['exams'], __('passreport.lessons').': '.$result['no_shows']['lessons'], __('passreport.theory').': '.$result['no_shows']['theory']], escape: '');
            fclose($out);
        }, "pass-rate-{$fromText}-{$toText}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function cell(string $text): string
    {
        return preg_match('/^[\s\x00]*[=+@-]|^[\t\r\n]/u', $text) === 1 ? "'".$text : $text;
    }
}
