<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Models\TestAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pokretanje probnog testa i slanje odgovora.
 */
final class TestAttemptController extends Controller
{
    public function start(Request $request)
    {
        $validated = $request->validate([
            'question_bank_id' => 'required|uuid|exists:question_banks,id',
        ]);

        $student = Student::where('user_id', $request->user()->id)->first();

        if (! $student) {
            return response()->json(['message' => 'Nema prijavljenog polaznika'], 404);
        }

        $attempt = TestAttempt::create([
            'organization_id' => $student->organization_id,
            'student_id' => $student->id,
            'question_bank_id' => $validated['question_bank_id'],
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        // Vrati pitanja bez tacnih odgovora (samo tekst i opcije)
        $questions = Question::where('question_bank_id', $validated['question_bank_id'])
            ->with('options:id,question_id,option_text,sort_order')
            ->get(['id', 'category', 'area', 'question_text']);

        return response()->json([
            'data' => [
                'attempt' => $attempt,
                'questions' => $questions,
            ],
        ], 201);
    }

    public function answers(Request $request, TestAttempt $testAttempt)
    {
        $student = Student::where('user_id', $request->user()->id)->first();

        if (! $student || $testAttempt->student_id !== $student->id) {
            return response()->json(['message' => 'Nemate pristup ovom testu'], 403);
        }

        if ($testAttempt->status !== 'in_progress') {
            return response()->json(['message' => 'Test već je završen'], 400);
        }

        $validated = $request->validate([
            'answers' => 'required|array|min:1',
            'answers.*.question_id' => 'required|uuid|exists:questions,id',
            'answers.*.option_id' => 'required|uuid|exists:question_options,id',
        ]);

        DB::transaction(function () use ($testAttempt, $validated) {
            $score = 0;

            foreach ($validated['answers'] as $ans) {
                $option = QuestionOption::find($ans['option_id']);
                $isCorrect = $option?->is_correct ?? false;

                TestAnswer::create([
                    'organization_id' => $testAttempt->organization_id,
                    'test_attempt_id' => $testAttempt->id,
                    'question_id' => $ans['question_id'],
                    'option_id' => $ans['option_id'],
                    'is_correct' => $isCorrect,
                ]);

                if ($isCorrect) {
                    $score++;
                }
            }

            $total = Question::where('question_bank_id', $testAttempt->question_bank_id)->count();

            $testAttempt->update([
                'status' => 'completed',
                'score' => $score,
                'max_score' => $total,
                'finished_at' => now(),
            ]);
        });

        $testAttempt->refresh();

        return response()->json([
            'data' => [
                'attempt' => $testAttempt,
                'score' => $testAttempt->score,
                'max_score' => $testAttempt->max_score,
                'percentage' => $testAttempt->max_score > 0 ? round(($testAttempt->score / $testAttempt->max_score) * 100, 2) : 0,
            ],
        ]);
    }
}