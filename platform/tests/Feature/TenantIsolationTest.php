<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Student;
use App\Support\Tenancy\MissingTenantContextException;
use Tests\DatabaseTestCase;

final class TenantIsolationTest extends DatabaseTestCase
{
    public function test_each_organization_sees_only_its_own_students(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();

        $this->selectOrganization($first->id);
        $studentA = Student::factory()->create(['organization_id' => $first->id]);

        $this->selectOrganization($second->id);
        $studentB = Student::factory()->create(['organization_id' => $second->id]);

        $this->assertSame([$studentB->id], Student::query()->pluck('id')->all());

        $this->selectOrganization($first->id);
        $this->assertSame([$studentA->id], Student::query()->pluck('id')->all());
    }

    public function test_student_query_requires_tenant_context(): void
    {
        $this->expectException(MissingTenantContextException::class);

        Student::query()->first();
    }
}
