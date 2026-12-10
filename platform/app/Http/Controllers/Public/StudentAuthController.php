<?php

namespace App\Http\Controllers\Public;

use App\Enums\OrganizationStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetUiLocale;
use App\Models\OrganizationMembership;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Studentska registracija i prijava (auth:sanctum).
 */
final class StudentAuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'string', Password::min(10)],
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'jmbg' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'organization_id' => ['required', 'uuid', Rule::exists('organizations', 'id')->where('status', OrganizationStatus::Active->value)],
            'locale' => 'nullable|string|in:bs,sr,hr,sl,mk,en',
        ]);

        $organizationId = $validated['organization_id'];
        [$user, $token] = DB::transaction(fn (): array => app(TenantContext::class)->runFor(
            $organizationId,
            function () use ($validated, $organizationId): array {
                app(SetsPostgresTenantVariable::class)->set($organizationId);
                $user = User::create([
                    'email' => $validated['email'],
                    'password_hash' => Hash::make($validated['password']),
                    'locale' => $validated['locale'] ?? SetUiLocale::DEFAULT,
                    'is_platform_admin' => false,
                ]);

                Student::create([
                    'organization_id' => $organizationId,
                    'user_id' => $user->id,
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'jmbg' => $validated['jmbg'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'locale' => $validated['locale'] ?? SetUiLocale::DEFAULT,
                ]);

                OrganizationMembership::create([
                    'organization_id' => $organizationId, 'user_id' => $user->id, 'role' => 'student',
                ]);

                return [$user, $user->createToken('student-app', ['student'], now()->addMinutes(self::tokenMinutes()))->plainTextToken];
            },
        ));

        return response()->json([
            'message' => 'Polaznik registrovan',
            'user' => ['id' => $user->id, 'email' => $user->email],
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], (string) $user->password_hash)) {
            return response()->json(['message' => 'Pogrešan email ili lozinka'], 401);
        }

        // Token je samo za polaznike. Osoblje i platformski administratori ulaze kroz panele s
        // dvostepenom prijavom; lozinka bez koda ne smije dati API pristup.
        if ($user->requiresLoginOtp() || $user->is_platform_admin || ! $this->hasStudentMembership($user)) {
            return response()->json(['message' => 'Pogrešan email ili lozinka'], 401);
        }

        $token = $user->createToken('student-app', ['student'], now()->addMinutes(self::tokenMinutes()))->plainTextToken;

        return response()->json([
            'message' => 'Uspješna prijava',
            'user' => ['id' => $user->id, 'email' => $user->email],
            'token' => $token,
        ]);
    }

    private function hasStudentMembership(User $user): bool
    {
        $today = now()->toDateString();

        return $user->organizationMemberships()
            ->where('role', 'student')
            ->where('active_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('active_until')->orWhere('active_until', '>=', $today))
            ->exists();
    }

    private static function tokenMinutes(): int
    {
        $configured = config('sanctum.expiration');
        $minutes = is_numeric($configured) ? (int) $configured : 0;

        return $minutes > 0 ? $minutes : 43200;
    }
}
