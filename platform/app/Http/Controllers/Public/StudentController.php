<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Http\Request;

/**
 * Studentski profil i pregled sopstvenih lekcija.
 */
final class StudentController extends Controller
{
    public function me(Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();

        if (! $student) {
            return response()->json(['message' => 'Nema prijavljenog polaznika'], 404);
        }

        return response()->json(['data' => $student]);
    }

    public function lessons(Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();

        if (! $student) {
            return response()->json(['message' => 'Nema prijavljenog polaznika'], 404);
        }

        $enrollmentIds = Enrollment::where('student_id', $student->id)->pluck('id');

        $lessons = Lesson::whereIn('enrollment_id', $enrollmentIds)
            ->with('instructor', 'vehicle')
            ->orderByDesc('starts_at')
            ->get(['id', 'enrollment_id', 'lesson_status', 'starts_at', 'ends_at', 'notes', 'instructor_id', 'vehicle_id']);

        return response()->json(['data' => $lessons]);
    }
}
