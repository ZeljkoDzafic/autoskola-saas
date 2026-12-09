<?php

namespace Database\Factories;

use App\Models\Exam;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        return [
            'exam_type' => 'theory',
            'exam_status' => 'scheduled',
            'scheduled_at' => now()->addDay(),
            'score' => null,
            'max_score' => null,
            'certificate_issued' => false,
        ];
    }
}
