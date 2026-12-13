<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Domain\Learning\LearningReport;
use App\Models\LearningAssignment;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV izvoz napretka ucenja po polazniku (audituje se; ćelije koje počinju formulom se neutrališu). */
final class ExportLearningReport
{
    public function __invoke(Request $request, LearningReport $report): StreamedResponse
    {
        Gate::authorize('viewAny', LearningAssignment::class);
        $data = $request->validate(['course' => ['nullable', 'uuid']]);
        $course = is_string($data['course'] ?? null) ? $data['course'] : null;
        $orgId = (string) app(TenantContext::class)->id();
        $rows = $report->csvRows($orgId, $course);

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $request->user()?->id, 'acting_organization_id' => $orgId, 'action' => 'learning.report_exported',
            'resource_type' => 'report', 'context' => json_encode(['course' => $course, 'rows' => count($rows) - 1], JSON_THROW_ON_ERROR),
        ]);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn (mixed $cell): mixed => is_string($cell) && preg_match('/^[=+\-@\t\r]/', $cell) === 1 ? "'".$cell : $cell, $row), escape: '');
            }
            fclose($out);
        }, 'napredak-ucenja.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
