<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Models\Enrollment;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportEnrollments
{
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Enrollment::class);

        $validated = $request->validate(['year' => ['nullable', 'integer', 'min:1900', 'max:2100']]);
        $year = (int) ($validated['year'] ?? today()->year);
        $organizationId = app(TenantContext::class)->id();

        $file = tmpfile();
        abort_if($file === false, 500);

        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, [
            __('practice.fields.enrolled_on'), __('practice.fields.first_name'), __('practice.fields.last_name'),
            __('practice.fields.category'), __('practice.fields.status'),
        ], escape: '');

        $rows = DB::table('enrollments')
            ->join('students', function ($join): void {
                $join->on('students.id', '=', 'enrollments.student_id')
                    ->on('students.organization_id', '=', 'enrollments.organization_id');
            })
            ->where('enrollments.organization_id', $organizationId)
            ->where('enrollments.enrolled_on', '>=', today()->setDate($year, 1, 1))
            ->where('enrollments.enrolled_on', '<', today()->setDate($year + 1, 1, 1))
            ->orderBy('enrollments.enrolled_on')->orderBy('enrollments.id')
            ->select(['enrollments.enrolled_on', 'students.first_name', 'students.last_name', 'enrollments.category', 'enrollments.status'])
            ->cursor();

        $count = 0;
        foreach ($rows as $enrollment) {
            fputcsv($file, [
                CarbonImmutable::parse($enrollment->enrolled_on)->toDateString(),
                $this->cell($enrollment->first_name),
                $this->cell($enrollment->last_name),
                $this->cell($enrollment->category),
                $this->cell($enrollment->status),
            ], escape: '');
            $count++;
        }

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'acting_organization_id' => $organizationId,
            'action' => 'enrollments.exported',
            'resource_type' => 'enrollments',
            'context' => json_encode(['year' => $year, 'rows' => $count], JSON_THROW_ON_ERROR),
        ]);

        return response()->streamDownload(static function () use ($file): void {
            rewind($file);
            fpassthru($file);
            fclose($file);
        }, "enrollments-{$year}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function cell(?string $text): string
    {
        $text ??= '';

        return preg_match('/^[\s\x00]*[=+@-]|^[\t\r\n]/u', $text) === 1 ? "'".$text : $text;
    }
}
