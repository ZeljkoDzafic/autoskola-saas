<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Domain\Directory\ProfileDirectory;
use App\Domain\Platform\Operations;
use App\Support\Cast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Obrada zahtjeva imenika (samo platformski admin; svaka radnja u platform_operations kontekstu i s audit zapisom). */
final class ManageDirectory
{
    public function approve(Request $request, Operations $ops, ProfileDirectory $profiles, string $claim): RedirectResponse
    {
        $request->validate(['organization_id' => ['required', 'uuid', 'exists:organizations,id']]);
        $ops->run(fn () => $profiles->approveClaim($claim, $request->string('organization_id')->toString(), Cast::str(auth()->id())));

        return $this->back();
    }

    public function reject(Request $request, Operations $ops, ProfileDirectory $profiles, string $claim): RedirectResponse
    {
        $ops->run(fn () => $profiles->rejectClaim($claim, Cast::str(auth()->id())));

        return $this->back();
    }

    public function changeDone(Operations $ops, string $change): RedirectResponse
    {
        $ops->run(function () use ($ops, $change): void {
            DB::table('profile_removal_requests')->where('id', $change)->where('status', 'pending')->update(['status' => 'done', 'handled_at' => now()]);
            $ops->audit('directory_profile.request_handled', 'profile_removal_request', $change);
        });

        return $this->back();
    }

    public function restore(Request $request, Operations $ops, ProfileDirectory $profiles, string $profile): RedirectResponse
    {
        $ops->run(fn () => $profiles->restore($profile, Cast::str(auth()->id())));

        return $this->back();
    }

    public function reportDone(Operations $ops, string $report): RedirectResponse
    {
        $ops->run(function () use ($ops, $report): void {
            DB::table('content_reports')->where('id', $report)->where('status', 'pending')->update(['status' => 'done', 'handled_at' => now()]);
            $ops->audit('content_report.handled', 'content_report', $report);
        });

        return $this->back();
    }

    public function import(Request $request, Operations $ops, ProfileDirectory $profiles): RedirectResponse
    {
        abort_unless(Operations::allowed(), 403);
        $request->validate(['file' => ['required', 'file', 'max:1024', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel']]);
        $result = $profiles->import((string) file_get_contents($request->file('file')->getRealPath()));
        if ($result['errors'] !== []) {
            $first = $result['errors'][0];

            return back()->withErrors(['file' => __('profile.admin.import_failed', ['line' => $first['line'], 'key' => $first['key']])]);
        }
        $ops->run(fn () => $ops->audit('directory_profile.imported', 'directory_profile', null));

        return back()->with('status', 'import');
    }

    private function back(): RedirectResponse
    {
        return back()->with('status', 'ok');
    }
}
