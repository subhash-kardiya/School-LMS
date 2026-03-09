<?php

namespace Database\Factories;

use App\Models\ParentModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class ParentModelFactory extends Factory
{
    protected $model = ParentModel::class;

    public function definition(): array
    {
        $fakerIn = fake('en_IN');
        $firstNames = ['Ramesh', 'Suresh', 'Mahesh', 'Rajesh', 'Mukesh', 'Sunita', 'Kiran', 'Anita', 'Rekha', 'Poonam'];
        $lastNames = ['Patel', 'Sharma', 'Verma', 'Singh', 'Joshi', 'Mehta', 'Yadav', 'Gupta', 'Nair', 'Iyer'];
        $fullName = $fakerIn->randomElement($firstNames) . ' ' . $fakerIn->randomElement($lastNames);

        return [
            'role_id' => null,
            'parent_name' => $fullName,
            'username' => 'parent' . fake()->unique()->numberBetween(1000, 9999),
            'email' => $fakerIn->unique()->safeEmail(),
            'password' => Hash::make('parent123'),
            'mobile_no' => '9' . $fakerIn->numerify('#########'),
            'address' => 'Near Bus Stand',
            'status' => 1,
        ];
    }
}
