<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Models\Student;
use App\Models\TheoryClassAttendee;
use App\Models\TrainingAssignment;
use App\Models\TrainingSubmission;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class Assignments
{
    public function index(Request $request)
    {
        $student = $this->student($request);
        $assignments = $this->visible($student)
            ->with('theoryClass')
            ->withExists(['submissions as submitted' => fn (Builder $query): Builder => $query
                ->where('organization_id', $student->organization_id)->where('student_id', $student->id)])
            ->latest('created_at')->paginate(20);

        return response()->view('student.assignments', compact('assignments'), headers: ['Cache-Control' => 'private, no-store']);
    }

    public function submit(Request $request, string $assignment)
    {
        $student = $this->student($request);
        $assignment = $this->visible($student)->lockForUpdate()->findOrFail($assignment);

        $identity = [
            'organization_id' => $student->organization_id,
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ];
        $existing = TrainingSubmission::query()->where($identity)->exists();
        if (! $existing) {
            abort_if($assignment->due_at?->isPast(), 422, __('assignments.closed'));
            TrainingSubmission::query()->firstOrCreate($identity);
        }

        return to_route('student.assignments.index', status: 303);
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()->id)->firstOrFail();
    }

    private function visible(Student $student): Builder
    {
        return TrainingAssignment::query()->where('organization_id', $student->organization_id)
            ->where('published', true)->whereIn('theory_class_id', TheoryClassAttendee::query()
            ->where('organization_id', $student->organization_id)->where('student_id', $student->id)->select('theory_class_id'));
    }
}
