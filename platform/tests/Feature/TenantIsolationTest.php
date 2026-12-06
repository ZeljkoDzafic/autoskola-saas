<?php

use App\Models\Organization;
use App\Models\Student;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('tenant A cannot read students from tenant B', function () {
    $orgA = Organization::factory()->create(['public_name' => 'AutoSkola A']);
    $orgB = Organization::factory()->create(['public_name' => 'AutoSkola B']);

    $studentA = Student::factory()->create(['organization_id' => $orgA->id, 'first_name' => 'A']);
    $studentB = Student::factory()->create(['organization_id' => $orgB->id, 'first_name' => 'B']);

    $user = User::factory()->create();

    // Simulate tenant context for org A
    app(\App\Support\Tenancy\TenantContext::class)->set($orgA->id);

    $students = Student::query()->get();
    expect($students->pluck('id'))->not->toContain($studentB->id);
    expect($students->pluck('id'))->toContain($studentA->id);
});

it('tenant B cannot read students from tenant A', function () {
    $orgA = Organization::factory()->create(['public_name' => 'AutoSkola A']);
    $orgB = Organization::factory()->create(['public_name' => 'AutoSkola B']);

    Student::factory()->create(['organization_id' => $orgA->id, 'first_name' => 'A']);
    $studentB = Student::factory()->create(['organization_id' => $orgB->id, 'first_name' => 'B']);

    app(\App\Support\Tenancy\TenantContext::class)->set($orgB->id);

    $students = Student::query()->get();
    expect($students->pluck('id'))->toContain($studentB->id);
    expect($students->count())->toBe(1);
});

it('query without TenantContext throws MissingTenantContextException', function () {
    app(\App\Support\Tenancy\TenantContext::class)->forget();

    $student = Student::factory()->create();

    expect(fn () => Student::query()->first())
        ->toThrow(\App\Support\Tenancy\MissingTenantContextException::class);
});
