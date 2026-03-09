<?php

namespace Database\Factories;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        $fakerIn = fake('en_IN');
        $firstNames = ['Aarav', 'Vivaan', 'Aditya', 'Krishna', 'Arjun', 'Rohan', 'Priya', 'Ananya', 'Kavya', 'Neha', 'Pooja', 'Riya'];
        $lastNames = ['Patel', 'Sharma', 'Verma', 'Singh', 'Joshi', 'Mehta', 'Yadav', 'Gupta', 'Nair', 'Iyer'];
        $cities = ['Ahmedabad', 'Rajkot', 'Surat', 'Vadodara', 'Jaipur', 'Indore', 'Pune', 'Nagpur', 'Lucknow', 'Bhopal'];
        $states = ['Gujarat', 'Rajasthan', 'Maharashtra', 'Madhya Pradesh', 'Uttar Pradesh'];
        $fullName = $fakerIn->randomElement($firstNames) . ' ' . $fakerIn->randomElement($lastNames);

        return [
            'role_id' => null,
            'name' => $fullName,
            'username' => 'teacher' . $fakerIn->unique()->numberBetween(1000, 9999),
            'email' => $fakerIn->unique()->safeEmail(),
            'password' => Hash::make('teacher123'),
            'mobile_no' => '9' . $fakerIn->numerify('#########'),
            'gender' => $fakerIn->randomElement(['male', 'female']),
            'date_of_birth' => $fakerIn->date('Y-m-d', '2000-01-01'),
            'address' => 'Near School Road',
            'city' => $fakerIn->randomElement($cities),
            'state' => $fakerIn->randomElement($states),
            'pincode' => $fakerIn->numerify('######'),
            'qualification' => $fakerIn->randomElement(['B.Ed', 'M.Ed', 'M.Sc', 'M.A']),
            'exp' => $fakerIn->numberBetween(2, 15),
            'join_date' => $fakerIn->date('Y-m-d', 'now'),
            'profile_image' => null,
            'status' => 1,
        ];
    }
}
