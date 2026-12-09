<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\DatabaseTestCase;

final class StudentAccessTest extends DatabaseTestCase
{
    private function user(string $role, bool $platformAdmin = false): array
    {
        $organization = Organization::factory()->create();
        $user = User::factory()->create(['password_hash' => bcrypt('Dovoljno-Dugacka-1'), 'is_platform_admin' => $platformAdmin]);
        $this->selectOrganization($organization->id);
        OrganizationMembership::create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => $role]);

        return [$user, $organization];
    }

    public function test_student_login_issues_an_expiring_student_token(): void
    {
        [$user] = $this->user('student');

        $response = $this->postJson('/public/student/login', ['email' => $user->email, 'password' => 'Dovoljno-Dugacka-1'])->assertOk();

        $token = DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->first();
        $this->assertNotNull($token);
        $this->assertNotNull($token->expires_at);
        $this->assertSame(['student'], json_decode((string) $token->abilities, true));
        $this->assertIsString($response->json('token'));
    }

    public function test_staff_and_platform_admin_get_no_api_token_from_password_alone(): void
    {
        config(['security.staff_mfa_required' => true]);

        [$staff] = $this->user('school_admin');
        [$admin] = $this->user('student', platformAdmin: true);

        $this->postJson('/public/student/login', ['email' => $staff->email, 'password' => 'Dovoljno-Dugacka-1'])->assertUnauthorized();
        $this->postJson('/public/student/login', ['email' => $admin->email, 'password' => 'Dovoljno-Dugacka-1'])->assertUnauthorized();
    }

    public function test_registration_rejects_short_passwords_and_inactive_schools(): void
    {
        $pending = Organization::factory()->create(['status' => 'pending']);

        $this->postJson('/public/student/register', [
            'email' => 'a@example.test', 'password' => 'short', 'first_name' => 'A', 'last_name' => 'B',
            'organization_id' => $pending->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['password', 'organization_id']);
    }

    public function test_student_api_requires_authentication(): void
    {
        $this->getJson('/public/student/me')->assertUnauthorized();
    }

    public function test_responses_carry_security_headers_without_breaking_inline_scripts(): void
    {
        $response = $this->get('/up');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString('default-src', $csp);
    }

    public function test_every_tenant_table_has_row_level_security_enabled(): void
    {
        $unprotected = DB::select("
            SELECT c.relname FROM pg_class c
            JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = 'public' AND c.relkind = 'r' AND NOT c.relrowsecurity
              AND EXISTS (SELECT 1 FROM information_schema.columns k
                          WHERE k.table_name = c.relname AND k.column_name = 'organization_id')
              AND c.relname NOT IN ('organization_memberships')
            ORDER BY 1
        ");

        $this->assertSame([], array_map(static fn ($row): string => $row->relname, $unprotected));
    }
}
