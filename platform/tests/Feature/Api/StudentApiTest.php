<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Organization;
use Tests\DatabaseTestCase;

final class StudentApiTest extends DatabaseTestCase
{
    public function test_registered_student_can_read_own_profile_with_token(): void
    {
        $organization = Organization::factory()->create();

        $register = $this->postJson('/public/student/register', [
            'email' => 'kandidat@example.test',
            'password' => 'Dovoljno-Dugacka-Lozinka-1',
            'first_name' => 'Amir',
            'last_name' => 'Hodzic',
            'organization_id' => $organization->id,
        ])->assertCreated();

        $token = $register->json('token');
        $this->assertIsString($token);

        $this->withToken($token)->getJson('/public/student/me')
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Amir');
    }
}
