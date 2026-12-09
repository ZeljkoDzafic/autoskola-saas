<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Platform\Operations;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Announcements
{
    public function index(Request $request)
    {
        $organization = app(TenantContext::class)->id();
        $optedIn = $this->membership($request)->where('marketing_opt_in', true)->exists();
        $messages = $this->visible($organization, $optedIn)
            ->select('id', 'title', 'body', 'kind', 'published_at')
            ->selectSub(DB::table('announcement_reads')->where('organization_id', $organization)
                ->where('user_id', $request->user()->id)->whereColumn('announcement_id', 'platform_announcements.id')
                ->select('read_at'), 'read_at')
            ->latest('published_at')->limit(50)->get();

        if ($request->routeIs('public.student.announcements') || $request->expectsJson()) {
            return response()->json(['data' => $messages, 'marketing_opt_in' => $optedIn], headers: ['Cache-Control' => 'private, no-store']);
        }

        return response()->view('student.announcements', compact('messages', 'optedIn'), headers: ['Cache-Control' => 'private, no-store']);
    }

    public function preferences(Request $request, Operations $ops)
    {
        $data = $request->validate(['marketing' => ['required', 'boolean']]);
        $enabled = (bool) $data['marketing'];
        $updated = $this->membership($request)->where('marketing_opt_in', '!=', $enabled)->update(['marketing_opt_in' => $enabled]);
        if ($updated !== 0) {
            $ops->audit($enabled ? 'announcement.marketing_opt_in' : 'announcement.marketing_opt_out', 'announcement', organization: app(TenantContext::class)->id());
        }

        return to_route('student.announcements', status: 303);
    }

    public function read(Request $request, Operations $ops, string $announcement)
    {
        $organization = app(TenantContext::class)->id();
        $membership = $this->membership($request)->lockForUpdate()->first(['marketing_opt_in']);
        abort_unless($membership !== null, 403);

        $message = $this->visible($organization, (bool) $membership->marketing_opt_in)
            ->where('id', $announcement)->lockForUpdate()->first(['id']);
        abort_if($message === null, 404);

        $inserted = DB::table('announcement_reads')->insertOrIgnore([
            'organization_id' => $organization, 'announcement_id' => $announcement, 'user_id' => $request->user()->id,
        ]);
        if ($inserted !== 0) {
            $ops->audit('announcement.read', 'announcement', $announcement, $organization);
        }

        return to_route('student.announcements', status: 303);
    }

    private function visible(string $organization, bool $optedIn): Builder
    {
        return DB::table('platform_announcements')->where('organization_id', $organization)
            ->whereNull('withdrawn_at')->where('published_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when(! $optedIn, fn ($query) => $query->where('kind', 'service'));
    }

    private function membership(Request $request): Builder
    {
        return DB::table('organization_memberships')->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()->id)->where('role', 'student')->where('active_from', '<=', today())
            ->where(fn ($query) => $query->whereNull('active_until')->orWhere('active_until', '>=', today()));
    }
}
