<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use Illuminate\Http\Request;

/**
 * Raspored teorijske nastave i prijava na časove.
 */
final class TheoryClassController extends Controller
{
    public function index(Request $request)
    {
        $classes = TheoryClass::query()
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->get(['id', 'title', 'category', 'starts_at', 'ends_at', 'capacity', 'instructor_id', 'location_id']);

        return response()->json(['data' => $classes]);
    }

    public function attend(Request $request, TheoryClass $theoryClass)
    {
        $student = Student::where('user_id', $request->user()->id)->first();

        if (! $student) {
            return response()->json(['message' => 'Nema prijavljenog polaznika'], 404);
        }

        $attendee = TheoryClassAttendee::firstOrCreate(
            [
                'organization_id' => $theoryClass->organization_id,
                'theory_class_id' => $theoryClass->id,
                'student_id' => $student->id,
            ],
            ['attended' => false]
        );

        return response()->json(['data' => $attendee, 'message' => 'Prijavljen na termin predavanja'], 201);
    }
}
