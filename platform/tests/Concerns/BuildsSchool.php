<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Location;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Student;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Authorization\Permission;

trait BuildsSchool
{
    protected Organization $org;

    protected Location $location;

    protected function school(): Organization
    {
        $this->org = Organization::factory()->create();
        $this->selectOrganization($this->org->id);
        $this->location = Location::create(['organization_id' => $this->org->id, 'name' => 'Centar']);

        return $this->org;
    }

    protected function vehicle(string $category = 'B', string $plate = 'A11-A-111', ?string $expiry = null): Vehicle
    {
        return Vehicle::create([
            'organization_id' => $this->org->id, 'location_id' => $this->location->id, 'license_plate' => $plate,
            'make' => 'Skoda', 'model' => 'Fabia', 'category' => $category, 'status' => 'active',
            'registration_expiry' => $expiry ?? '2030-01-01',
        ]);
    }

    protected function instructor(string $name = 'Instruktor 1', bool $withUser = false): Instructor
    {
        $user = $withUser ? User::factory()->create() : null;
        if ($user !== null) {
            OrganizationMembership::create([
                'organization_id' => $this->org->id, 'user_id' => $user->id, 'role' => 'instructor',
                'permissions' => ['student.read', 'lesson.manage', 'exam.manage'],
            ]);
        }

        return Instructor::create([
            'organization_id' => $this->org->id, 'user_id' => $user?->id, 'display_name' => $name, 'status' => 'active',
            'location_id' => $this->location->id,
        ]);
    }

    /** @return array{0: Student, 1: Enrollment, 2: User} */
    protected function student(string $category = 'B', ?int $minutes = null): array
    {
        $user = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $this->org->id, 'user_id' => $user->id, 'role' => 'student']);
        $student = Student::factory()->create(['organization_id' => $this->org->id, 'user_id' => $user->id]);
        $enrollment = Enrollment::factory()->create([
            'organization_id' => $this->org->id, 'student_id' => $student->id, 'category' => $category, 'training_minutes' => $minutes,
        ]);

        return [$student, $enrollment, $user];
    }

    protected function staff(string $role = 'school_admin'): User
    {
        $user = User::factory()->create();
        OrganizationMembership::create([
            'organization_id' => $this->org->id, 'user_id' => $user->id, 'role' => $role,
            'permissions' => array_column(Permission::cases(), 'value'),
        ]);

        return $user;
    }
}
