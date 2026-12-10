<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Privacy\AccountRequests;
use App\Domain\Privacy\MarketingConsentService;
use App\Domain\Privacy\StudentDataExport;
use App\Models\MarketingConsent;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

/** Privatnost polaznika u portalu (B1/B2): izvoz podataka, zakazivanje i opoziv brisanja, marketinski pristanak za poruke o ispitu. */
final class Privacy
{
    public function index(Request $request, AccountRequests $requests, MarketingConsentService $consents): View
    {
        $student = $this->student($request);

        return view('student.privacy', [
            'pending' => $requests->pendingErasure($this->user($request)), 'days' => config()->integer('privacy.erasure_grace_days'),
            'consent' => $consents->active($student), 'version' => MarketingConsentService::NOTICE_VERSIONS[MarketingConsent::PURPOSE_EXAM_MESSAGES],
        ]);
    }

    public function export(Request $request, StudentDataExport $export): Response
    {
        $data = $export->build($this->user($request));

        return response(json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json; charset=utf-8', 'Content-Disposition' => 'attachment; filename="vozacka-podaci.json"', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function erase(Request $request, AccountRequests $requests): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string'], 'phrase' => ['required', 'in:OBRISI']]);
        if (! Hash::check(is_string($data['password']) ? $data['password'] : '', (string) $this->user($request)->password_hash)) {
            return back()->withErrors(['password' => __('privacy.portal.bad_password')]);
        }
        try {
            $requests->scheduleForUser($this->user($request));
        } catch (\DomainException) {
            return back()->withErrors(['password' => __('privacy.portal.not_erasable')]);
        }

        return to_route('student.privacy.index', status: 303)->with('status', __('privacy.portal.scheduled'));
    }

    public function cancel(Request $request, AccountRequests $requests): RedirectResponse
    {
        $requests->cancel($this->user($request));

        return to_route('student.privacy.index', status: 303)->with('status', __('privacy.portal.cancelled'));
    }

    public function consent(Request $request, MarketingConsentService $consents): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:grant,revoke']]);
        $student = $this->student($request);
        $data['action'] === 'grant'
            ? $consents->grant($student, MarketingConsent::SOURCE_PORTAL, MarketingConsent::PURPOSE_EXAM_MESSAGES, (string) $this->user($request)->id)
            : $consents->revoke($student, MarketingConsent::PURPOSE_EXAM_MESSAGES, (string) $this->user($request)->id);

        return to_route('student.privacy.index', status: 303)->with('status', __('privacy.portal.saved'));
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())->where('user_id', $this->user($request)->id)->firstOrFail();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
