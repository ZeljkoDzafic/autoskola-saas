<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use Tests\DatabaseTestCase;

final class StaffMfaTest extends DatabaseTestCase
{
    public function test_staff_requires_login_code_only_when_enforced(): void
    {
        $organization = Organization::factory()->create();
        $staff = User::factory()->create();
        $this->selectOrganization($organization->id);
        OrganizationMembership::create(['organization_id' => $organization->id, 'user_id' => $staff->id, 'role' => 'school_admin']);

        config(['security.staff_mfa_required' => false]);
        $this->assertFalse($staff->requiresLoginOtp());

        config(['security.staff_mfa_required' => true]);
        $this->assertTrue($staff->requiresLoginOtp());
    }

    public function test_per_user_flag_forces_login_code(): void
    {
        $user = User::factory()->create(['mfa_required' => true]);

        $this->assertTrue($user->requiresLoginOtp());
    }

    public function test_email_authentication_can_be_toggled(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->hasEmailAuthentication());

        $user->toggleEmailAuthentication(true);

        $this->assertTrue($user->fresh()->hasEmailAuthentication());
        $this->assertSame($user->email, $user->getEmailAuthenticationEmail());
    }
}
