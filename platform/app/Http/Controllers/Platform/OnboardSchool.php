<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Platform\Operations;
use App\Http\Middleware\SetUiLocale;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use App\Support\Authorization\Permission;
use App\Support\Legal\LegalAcceptance;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

final class OnboardSchool
{
    public function issue(Request $request, Operations $operations)
    {
        abort_unless(Operations::allowed(), 403);
        $data = $request->validate([
            'legal_name' => ['required', 'string', 'max:150'],
            'public_name' => ['required', 'string', 'max:150'],
            'country_code' => ['required', 'in:BA,RS,HR,ME,MK,SI'],
            'email' => ['required', 'string', 'email', 'max:254'],
        ]);

        $link = $operations->run(function () use ($operations, $data): string {
            $organization = Organization::create([
                'legal_name' => $data['legal_name'], 'public_name' => $data['public_name'],
                'country_code' => $data['country_code'], 'status' => 'pending',
            ]);
            app(EntitlementService::class)->startTrial($organization->id);
            $id = (string) Str::uuid();
            $secret = bin2hex(random_bytes(32));
            DB::table('school_owner_invites')->insert([
                'id' => $id, 'organization_id' => $organization->id, 'email' => mb_strtolower($data['email']),
                'secret_hash' => hash('sha256', $secret), 'expires_at' => now()->addDay(),
            ]);
            $operations->audit('school.invite_issued', 'school_invite', $id, $organization->id);

            return route('school.invite.show', ['school' => $organization->id, 'invite' => $id, 'key' => $secret]);
        });

        return response()->view('filament.platform.school-invite', compact('link'), headers: ['Cache-Control' => 'private, no-store']);
    }

    public function show(Request $request, string $school, string $invite)
    {
        $key = $request->query('key');
        $record = DB::transaction(fn (): object => $this->invite($school, $invite, $key));
        $organization = Organization::query()->findOrFail($school);
        $exists = User::query()->where('email', $record->email)->exists();

        return response()->view('practice.accept-school-invite', compact('organization', 'school', 'invite', 'key', 'record', 'exists'), headers: ['Cache-Control' => 'private, no-store']);
    }

    public function accept(Request $request, Operations $operations, string $school, string $invite)
    {
        $key = $request->input('key');
        $request->validate(['accept_legal' => ['accepted']], ['accept_legal.accepted' => __('legal.register_required')]);
        $user = DB::transaction(function () use ($request, $school, $invite, $key): User {
            $record = $this->invite($school, $invite, $key, lock: true);
            $existing = User::query()->where('email', $record->email)->first();
            if ($existing !== null) {
                if (Auth::guest()) {
                    $password = $request->input('password');
                    abort_unless(is_string($password) && strlen($password) <= 72
                        && $existing->password_hash !== null && Hash::check($password, $existing->password_hash), 403);
                } else {
                    abort_unless(Auth::id() === $existing->id, 403);
                }
                $owner = $existing;
            } else {
                abort_unless(Auth::guest(), 403);
                $data = $request->validate(['password' => ['required', 'confirmed', Password::min(12), 'max:72']]);
                $locale = app()->getLocale();
                $owner = User::create([
                    'email' => $record->email,
                    'password_hash' => Hash::make($data['password']),
                    'locale' => in_array($locale, SetUiLocale::SUPPORTED, true) ? $locale : SetUiLocale::DEFAULT,
                ]);
            }

            OrganizationMembership::query()->firstOrCreate([
                'organization_id' => $school, 'user_id' => $owner->id, 'role' => 'owner',
            ], [
                'permissions' => array_column(Permission::cases(), 'value'),
                'active_from' => today(),
            ]);

            DB::table('school_owner_invites')->where('organization_id', $school)->where('id', $invite)
                ->update(['accepted_at' => now()]);
            LegalAcceptance::record($owner->id, 'school_invite');

            DB::table('access_audit_logs')->insert([
                'actor_user_id' => $owner->id, 'acting_organization_id' => $school,
                'action' => 'school.invite_accepted', 'resource_type' => 'school_invite', 'resource_id' => $invite,
            ]);

            return $owner;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_organization_id', $school);

        return to_route('filament.practice.pages.dashboard', status: 303);
    }

    private function invite(string $school, string $invite, mixed $key, bool $lock = false): object
    {
        abort_unless(is_string($key) && strlen($key) === 64 && ctype_xdigit($key), 404);
        app(SetsPostgresTenantVariable::class)->set($school);
        $query = DB::table('school_owner_invites')->where('organization_id', $school)->where('id', $invite)
            ->whereNull('accepted_at')->where('expires_at', '>', now());
        $record = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($record !== null && hash_equals($record->secret_hash, hash('sha256', $key)), 404);

        return $record;
    }
}
