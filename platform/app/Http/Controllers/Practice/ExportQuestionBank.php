<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Domain\Training\QuestionExporter;
use App\Models\QuestionBank;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Izvoz banke pitanja (CSV/JSON) u formatu koji prima uvoz; samo pitanja vlastite skole, uz audit. */
final class ExportQuestionBank
{
    public function __invoke(Request $request, QuestionExporter $exporter, string $bank, string $format): Response
    {
        Gate::authorize('viewAny', QuestionBank::class);
        $orgId = app(TenantContext::class)->id();
        $record = QuestionBank::query()->where('organization_id', $orgId)->findOrFail($bank);

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $orgId, 'action' => 'question_bank.exported',
            'resource_type' => 'question_bank', 'resource_id' => $record->id, 'context' => json_encode(['format' => $format], JSON_THROW_ON_ERROR),
        ]);

        $name = Str::slug($record->name).'-v'.$record->version;
        $headers = ['Cache-Control' => 'private, no-store'];

        return $format === 'json'
            ? response($exporter->json($record), 200, $headers + ['Content-Type' => 'application/json; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$name.'.json"'])
            : response("\xEF\xBB\xBF".$exporter->csv($record), 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$name.'.csv"']);
    }
}
