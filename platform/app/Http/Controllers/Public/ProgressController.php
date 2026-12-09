<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentProgress;
use Illuminate\Http\Request;

/**
 * Progres polaznika (odometar).
 */
final class ProgressController extends Controller
{
    public function show(Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();

        if (! $student) {
            return response()->json(['message' => 'Nema prijavljenog polaznika'], 404);
        }

        $progress = StudentProgress::where('student_id', $student->id)
            ->orderBy('category')
            ->get(['category', 'lessons_completed', 'theory_hours', 'simulator_hours', 'tests_passed', 'tests_failed', 'last_activity_at']);

        return response()->json(['data' => $progress]);
    }
}
