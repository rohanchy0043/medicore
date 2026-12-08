<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PatientFactory extends Factory
{
    protected $model = \App\Models\Patient::class;
    public function definition(): array
    {
        return ['patient_number' => 'PT-'.strtoupper(Str::random(8)), 'first_name' => fake()->firstName(), 'last_name' => fake()->lastName(), 'date_of_birth' => fake()->dateTimeBetween('-70 years', '-1 year')->format('Y-m-d'), 'gender' => 'Prefer not to say', 'phone' => '+977-'.fake()->unique()->numerify('##########'), 'email' => fake()->unique()->safeEmail(), 'address' => fake()->address()];
    }
}
