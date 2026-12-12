<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Deadlines\DeadlineService;
use App\Domain\Training\ExamReadiness;
use App\Domain\Training\SpacedRepetition;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentDeadline;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pametne dorade za polaznika (API): rokovi, indikator spremnosti za teorijski ispit i stanje ponavljanja gresaka. Samo vlastiti podaci. */
final class StudentInsightsController extends Controller
{
    public function deadlines(Request $request, DeadlineService $deadlines): JsonResponse
    {
        $student = $this->student($request);

        return response()->json(['data' => $deadlines->forStudent($student, 50)->map(fn (StudentDeadline $d): array => [
            'id' => $d->id, 'kind' => $d->kind, 'label' => $d->label, 'due_on' => $d->due_on->toDateString(),
            'status' => DeadlineService::status($d), 'days_left' => DeadlineService::daysLeft($d),
        ])->values()]);
    }

    public function readiness(Request $request, ExamReadiness $readiness): JsonResponse
    {
        return response()->json([
            'data' => $readiness->forStudent($this->student($request)),
            'meta' => ['disclaimer' => __('smart.readiness.disclaimer')],
        ]);
    }

    public function review(Request $request, SpacedRepetition $review): JsonResponse
    {
        return response()->json(['data' => $review->summary($this->student($request))]);
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()?->id)->firstOrFail();
    }
}
