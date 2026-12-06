<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Studentski endpoint za pregled i evidence ispita/testova.
 * Autentikovan je kroz Sanctum (api token) ili studentsku sesiju.
 */
final class ExamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Neautorizovano'], 401);
        }

        $student = Student::query()->where('user_id', $user->id)->first();
        if (! $student) {
            return response()->json(['message' => 'Nema prijavljenog polaznika'], 404);
        }

        $exams = Exam::query()
            ->where('student_id', $student->id)
            ->orderByDesc('scheduled_at')
            ->get(['id', 'exam_type', 'exam_status', 'scheduled_at', 'taken_at', 'score', 'max_score', 'certificate_issued']);

        return response()->json(['data' => $exams]);
    }

    public function show(Request $request, Exam $exam)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Neautorizovano'], 401);
        }

        $student = Student::query()->where('user_id', $user->id)->first();
        if (! $student || $exam->student_id !== $student->id) {
            return response()->json(['message' => 'Nemate pristup ovom ispitu'], 403);
        }

        return response()->json(['data' => $exam]);
    }

    public function recordResult(Request $request, Exam $exam)
    {
        $user = $request->user();
        if (! $user || ! $user->is_platform_admin) {
            return response()->json(['message' => 'Samo platform admin može beležiti rezultate'], 403);
        }

        $validated = $request->validate([
            'exam_status' => 'required|in:passed,failed,cancelled,no_show',
            'score' => 'sometimes|integer|min:0',
            'max_score' => 'sometimes|integer|min:1',
            'taken_at' => 'sometimes|date',
            'result_notes' => 'sometimes|string',
            'certificate_issued' => 'sometimes|boolean',
        ]);

        $exam->update($validated);

        return response()->json(['data' => $exam->fresh()]);
    }
}
