<?php

namespace Database\Factories;

use App\Models\Certificate;
use Illuminate\Database\Eloquent\Factories\Factory;

class CertificateFactory extends Factory
{
    protected $model = Certificate::class;

    public function definition(): array
    {
        return [
            'student_id' => null,
            'certificate_no' => null,
            'certificate_type' => fake()->randomElement(['bonafide', 'leaving']),
            'class_id' => null,
            'academic_year_id' => null,
            'issue_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'reason' => fake()->sentence(6),
            'status' => fake()->randomElement(['pending', 'approved', 'rejected']),
            'approved_by' => null,
            'created_by' => null,
        ];
    }
}
