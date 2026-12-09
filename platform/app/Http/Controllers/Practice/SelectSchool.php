<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SelectSchool
{
    public function index(Request $request)
    {
        $schools = $this->available($request)->select('organizations.id', 'organizations.public_name')
            ->distinct()->orderBy('organizations.public_name')->get();
        abort_if($schools->isEmpty(), 403);

        return view('practice.select-school', compact('schools'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['school' => ['required', 'uuid']]);
        abort_unless($this->available($request)->where('organization_memberships.organization_id', $data['school'])->exists(), 403);
        $request->session()->put('active_organization_id', $data['school']);

        return to_route('filament.practice.pages.dashboard', status: 303);
    }

    private function available(Request $request): Builder
    {
        return DB::table('organization_memberships')
            ->join('organizations', 'organizations.id', '=', 'organization_memberships.organization_id')
            ->where('organization_memberships.user_id', $request->user()->id)
            ->where('organization_memberships.role', '!=', 'student')
            ->where('organization_memberships.active_from', '<=', today())
            ->where(fn (Builder $query): Builder => $query->whereNull('organization_memberships.active_until')
                ->orWhere('organization_memberships.active_until', '>=', today()));
    }
}
