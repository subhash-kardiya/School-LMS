<?php

namespace Database\Factories;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-7 days', '+7 days');
        $end = (clone $start)->modify('+7 days');
        $targetRole = fake()->randomElement(['all', 'teacher', 'student', 'parent']);

        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'level' => fake()->randomElement(['system', 'school', 'class']),
            'school_id' => null,
            'target_role' => $targetRole,
            'role_type' => $targetRole,
            'class_id' => null,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'created_by' => null,
            'created_by_role' => fake()->randomElement(['admin', 'teacher']),
            'status' => fake()->randomElement(['active', 'inactive']),
        ];
    }
}
