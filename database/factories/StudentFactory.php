<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        $fakerIn = fake('en_IN');
        $firstNames = ['Aarav', 'Vivaan', 'Aditya', 'Krishna', 'Arjun', 'Rohan', 'Saanvi', 'Ananya', 'Kavya', 'Neha', 'Ishita', 'Diya'];
        $lastNames = ['Patel', 'Sharma', 'Verma', 'Singh', 'Joshi', 'Mehta', 'Yadav', 'Gupta', 'Nair', 'Iyer'];
        $cities = ['Ahmedabad', 'Rajkot', 'Surat', 'Vadodara', 'Jaipur', 'Indore', 'Pune', 'Nagpur', 'Lucknow', 'Bhopal'];
        $states = ['Gujarat', 'Rajasthan', 'Maharashtra', 'Madhya Pradesh', 'Uttar Pradesh'];
        $fullName = $fakerIn->randomElement($firstNames) . ' ' . $fakerIn->randomElement($lastNames);

        return [
            'role_id' => null,
            'student_name' => $fullName,
            'roll_no' => (string) $fakerIn->numberBetween(1, 60),
            'username' => 'student' . $fakerIn->unique()->numberBetween(1000, 9999),
            'email' => $fakerIn->unique()->safeEmail(),
            'password' => Hash::make('student123'),
            'mobile_no' => '9' . $fakerIn->numerify('#########'),
            'gender' => $fakerIn->randomElement(['male', 'female']),
            'date_of_birth' => $fakerIn->date('Y-m-d', '2017-12-31'),
            'address' => 'Near Main Market',
            'city' => $fakerIn->randomElement($cities),
            'state' => $fakerIn->randomElement($states),
            'pincode' => $fakerIn->numerify('######'),
            'profile_image' => null,
            'class_id' => null,
            'section_id' => null,
            'academic_year_id' => null,
            'parent_id' => null,
            'status' => 1,
        ];
    }
}
