<?php

namespace App\Livewire\Student;

use App\Domain\Deadlines\DeadlineService;
use App\Domain\Directory\SchoolReviewEligibility;
use App\Domain\Requirements\ExamRequirements;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class StudentPortal extends Component
{
    public function render()
    {
        $organizationId = app(TenantContext::class)->id();
        $student = Student::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', Auth::id())
            ->first();

        $lessons = $student ? Lesson::query()
            ->where('organization_id', $organizationId)
            ->whereHas('enrollment', fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->where('student_id', $student->id)) : null;
        $reminder = $lessons === null ? null : (clone $lessons)
            ->where('lesson_status', 'scheduled')->where('starts_at', '>=', now())
            ->where('starts_at', '<=', now()->addHours(24))->orderBy('starts_at')->first();

        $review = $student ? DB::table('school_reviews')->where('organization_id', $organizationId)
            ->where('student_id', $student->id)->first(['rating', 'body']) : null;

        $requirements = [];
        if ($student !== null) {
            foreach (Enrollment::query()->where('organization_id', $organizationId)->where('student_id', $student->id)->where('status', 'active')->orderBy('enrolled_on')->limit(5)->get() as $enrollment) {
                $result = app(ExamRequirements::class)->forEnrollment($enrollment);
                if ($result['configured'] && $result['conditions'] !== []) {
                    $requirements[] = ['category' => $enrollment->category] + $result;
                }
            }
        }

        return view('livewire.student.student-portal', [
            'deadlines' => $student !== null ? app(DeadlineService::class)->forStudent($student, 10) : [],
            'requirements' => $requirements,
            'student' => $student,
            'review' => $review,
            'canReview' => $student !== null && $organizationId !== null && app(SchoolReviewEligibility::class)->canReview($organizationId, $student->id),
            'reminder' => $reminder,
            'packages' => $student ? Enrollment::query()->where('organization_id', $organizationId)
                ->where('student_id', $student->id)->whereNotNull('training_minutes')
                ->withTrainingBalance($organizationId)->latest('enrolled_on')->limit(10)->get() : [],
            'lessons' => $lessons?->orderBy('starts_at')->limit(10)->get() ?? [],
            'exams' => $student ? Exam::query()
                ->where('organization_id', $organizationId)
                ->where('student_id', $student->id)
                ->orderBy('scheduled_at')->limit(10)->get() : [],
        ]);
    }
}
