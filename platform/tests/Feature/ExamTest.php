<?php

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('can create and list exams for a student within one tenant', function () {
    $org = Organization::factory()->create(['public_name' => 'Test AutoSkola']);
    $student = Student::factory()->create(['organization_id' => $org->id]);
    $enrollment = Enrollment::factory()->create([
        'organization_id' => $org->id,
        'student_id' => $student->id,
    ]);

    app(\App\Support\Tenancy\TenantContext::class)->set($org->id);

    $exam = Exam::factory()->create([
        'organization_id' => $org->id,
        'enrollment_id' => $enrollment->id,
        'student_id' => $student->id,
        'exam_type' => 'theory',
        'exam_status' => 'scheduled',
    ]);

    expect($exam->exam_type)->toBe('theory');
    expect($exam->organization_id)->toBe($org->id);

    $exams = Exam::query()->where('student_id', $student->id)->get();
    expect($exams->count())->toBe(1);
});

it('tenant isolation applies to exams', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();

    $studentA = Student::factory()->create(['organization_id' => $orgA->id]);
    $studentB = Student::factory()->create(['organization_id' => $orgB->id]);

    $enrollmentA = Enrollment::factory()->create(['organization_id' => $orgA->id, 'student_id' => $studentA->id]);
    $enrollmentB = Enrollment::factory()->create(['organization_id' => $orgB->id, 'student_id' => $studentB->id]);

    Exam::factory()->create(['organization_id' => $orgA->id, 'enrollment_id' => $enrollmentA->id, 'student_id' => $studentA->id]);
    $examB = Exam::factory()->create(['organization_id' => $orgB->id, 'enrollment_id' => $enrollmentB->id, 'student_id' => $studentB->id]);

    app(\App\Support\Tenancy\TenantContext::class)->set($orgA->id);

    $exams = Exam::query()->get();
    expect($exams->pluck('id'))->not->toContain($examB->id);
    expect($exams->count())->toBe(1);
});

it('exam supports passed and failed statuses', function () {
    $org = Organization::factory()->create();
    $student = Student::factory()->create(['organization_id' => $org->id]);
    $enrollment = Enrollment::factory()->create(['organization_id' => $org->id, 'student_id' => $student->id]);

    app(\App\Support\Tenancy\TenantContext::class)->set($org->id);

    $passed = Exam::factory()->create([
        'organization_id' => $org->id,
        'enrollment_id' => $enrollment->id,
        'student_id' => $student->id,
        'exam_type' => 'practical',
        'exam_status' => 'passed',
        'score' => 85,
        'max_score' => 100,
    ]);

    expect($passed->isPassed())->toBeTrue();
    expect($passed->score)->toBe(85);
});
