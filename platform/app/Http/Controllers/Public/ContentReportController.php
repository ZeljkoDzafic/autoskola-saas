<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Javna prijava sadrzaja (autorska prava / ispravka): zapis ide u pregled platforme; nista se ne salje automatski. */
final class ContentReportController extends Controller
{
    public function form(): View
    {
        return view('public.report-content');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:copyright,correction,other'], 'reference' => ['required', 'string', 'min:3', 'max:500'],
            'message' => ['required', 'string', 'min:10', 'max:4000'], 'contact_email' => ['required', 'email:rfc', 'max:160'], 'website' => ['nullable', 'max:0'],
        ]);
        unset($data['website']);
        DB::table('content_reports')->insert($data);
        DB::table('access_audit_logs')->insert(['action' => 'content_report.submitted', 'resource_type' => 'content_report', 'context' => json_encode(['kind' => $data['kind']], JSON_THROW_ON_ERROR)]);

        return to_route('reports.form', status: 303)->with('status', 'sent');
    }
}
