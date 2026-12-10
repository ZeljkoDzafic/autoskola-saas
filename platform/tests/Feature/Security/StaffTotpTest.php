<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\OrganizationMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class StaffTotpTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function owner(): User
    {
        $this->school();
        $user = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $this->org->id, 'user_id' => $user->id, 'role' => 'owner', 'permissions' => ['student.read', 'lesson.manage', 'exam.manage', 'student.write', 'billing.read', 'vehicle.manage', 'instructor.manage']]);

        return $user;
    }

    public function test_secret_and_recovery_codes_are_encrypted_at_rest_and_changes_are_audited_without_secrets(): void
    {
        $user = $this->owner();
        $this->assertFalse($user->hasAppAuthentication());

        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $user->saveAppAuthenticationRecoveryCodes(['hash-a', 'hash-b']);
        $raw = DB::table('users')->where('id', $user->id)->first();

        $this->assertTrue($user->fresh()->hasAppAuthentication());
        $this->assertSame('JBSWY3DPEHPK3PXP', $user->fresh()->getAppAuthenticationSecret());
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', (string) $raw->app_authentication_secret);
        $this->assertStringNotContainsString('hash-a', (string) $raw->app_authentication_recovery_codes);
        $this->assertSame(['hash-a', 'hash-b'], $user->fresh()->getAppAuthenticationRecoveryCodes());

        $user->saveAppAuthenticationRecoveryCodes(['hash-b']);
        $user->saveAppAuthenticationSecret(null);

        $actions = DB::table('access_audit_logs')->where('resource_id', $user->id)->pluck('action')->all();
        foreach (['user.totp_enabled', 'user.totp_recovery_codes_issued', 'user.totp_recovery_code_used', 'user.totp_disabled'] as $expected) {
            $this->assertContains($expected, $actions);
        }
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', json_encode(DB::table('access_audit_logs')->get(), JSON_THROW_ON_ERROR));
    }

    public function test_owner_without_totp_is_redirected_to_profile_when_policy_is_on(): void
    {
        $owner = $this->owner();
        $session = ['active_organization_id' => $this->org->id];

        config(['security.owner_totp_required' => false]);
        $this->actingAs($owner)->withSession($session)->get('/practice/pretplata')->assertOk();

        config(['security.owner_totp_required' => true]);
        $this->actingAs($owner)->withSession($session)->get('/practice/pretplata')->assertRedirect();

        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($owner->fresh())->withSession($session)->get('/practice/pretplata')->assertOk();
    }

    public function test_policy_does_not_apply_to_non_owner_staff(): void
    {
        $this->school();
        config(['security.owner_totp_required' => true]);
        $staff = $this->staff('admin');

        $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id])->get('/practice/sedmica-vozila')->assertOk();
    }

    public function test_profile_page_offers_authenticator_app_setup_without_new_dependencies(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->withSession(['active_organization_id' => $this->org->id])->get('/practice/profile')->assertOk()->assertSee('Authenticator', false);
    }
}
