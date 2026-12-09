<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\OrganizationMembership;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Studentska registracija i prijava (auth:sanctum).
 */
final class StudentAuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'jmbg' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'organization_id' => 'required|uuid|exists:organizations,id',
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
                    'locale' => $validated['locale'] ?? 'bs',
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
                    'locale' => $validated['locale'] ?? 'bs',
                ]);

                OrganizationMembership::create([
                    'organization_id' => $organizationId, 'user_id' => $user->id, 'role' => 'student',
                ]);

                return [$user, $user->createToken('student-app')->plainTextToken];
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

        if (! $user || ! Hash::check($validated['password'], $user->password_hash)) {
            return response()->json(['message' => 'Pogrešan email ili lozinka'], 401);
        }

        $token = $user->createToken('student-app')->plainTextToken;

        return response()->json([
            'message' => 'Uspješna prijava',
            'user' => ['id' => $user->id, 'email' => $user->email],
            'token' => $token,
        ]);
    }
}
