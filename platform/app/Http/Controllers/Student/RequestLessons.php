<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Models\Enrollment;
use App\Models\LessonRequest;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

final class RequestLessons
{
    public function index(Request $request)
    {
        $organizationId = app(TenantContext::class)->id();
        $student = $this->student($request);
        $mine = Enrollment::query()->where('organization_id', $organizationId)->where('student_id', $student->id);
        $enrollments = (clone $mine)->where('status', 'active')->latest('enrolled_on')->get();
        $requests = LessonRequest::query()->where('organization_id', $organizationId)
            ->where('student_id', $student->id)
            ->latest('created_at')->limit(20)->get();

        return view('student.lesson-requests', compact('enrollments', 'requests'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'uuid'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
        ]);
        $organizationId = app(TenantContext::class)->id();
        $student = $this->student($request);
        $enrollment = Enrollment::query()->where('organization_id', $organizationId)->where('student_id', $student->id)
            ->where('status', 'active')->lockForUpdate()->findOrFail($data['enrollment_id']);

        LessonRequest::query()->where('organization_id', $organizationId)->firstOrCreate([
            'organization_id' => $organizationId, 'enrollment_id' => $enrollment->id,
            'starts_at' => $data['starts_at'], 'status' => 'pending',
        ], ['ends_at' => $data['ends_at'], 'student_id' => $student->id]);

        return to_route('student.lesson-requests.index', status: 303);
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()->id)->firstOrFail();
    }
}
