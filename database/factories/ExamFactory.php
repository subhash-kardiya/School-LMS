<?php

namespace Database\Factories;

use App\Models\Exam;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+30 days');
        $end = (clone $start)->modify('+0 day');

        return [
            'name' => fake()->randomElement(['Mid Term', 'Preliminary Exam', 'Final Exam']),
            'academic_year_id' => null,
            'class_id' => null,
            'section_id' => null,
            'subject_name' => fake()->randomElement(['Mathematics', 'Science', 'English']),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'room_no' => 'Room-1',
            'total_mark' => 100,
            'passing_mark' => 33,
            'result_declared' => false,
            'status' => true,
        ];
    }
}
