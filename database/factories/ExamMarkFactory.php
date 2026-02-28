<?php

namespace Database\Factories;

use App\Models\ExamMark;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamMarkFactory extends Factory
{
    protected $model = ExamMark::class;

    public function definition(): array
    {
        return [
            'exam_id' => null,
            'student_id' => null,
            'class_id' => null,
            'section_id' => null,
            'subject_id' => null,
            'academic_year_id' => null,
            'marks_obtained' => fake()->randomFloat(2, 20, 98),
            'grades' => fake()->randomElement(['A+', 'A', 'B+', 'B', 'C', 'D']),
            'status' => 1,
        ];
    }
}
