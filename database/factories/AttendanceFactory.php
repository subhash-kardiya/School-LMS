<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Attendance>
 */
class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        $student = Student::query()->inRandomOrder()->first();

        return [
            'student_id' => $student?->id ?? Student::factory(),
            'academic_year_id' => $student?->academic_year_id,
            'class_id' => $student?->class_id,
            'section_id' => $student?->section_id,
            'date' => $this->faker->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'status' => $this->faker->randomElement(['present', 'absent', 'present', 'absent']),
        ];
    }
}
