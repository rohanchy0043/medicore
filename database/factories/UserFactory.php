<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = \App\Models\User::class;
    protected static ?string $password;
    public function definition(): array
    {
        return ['name' => fake()->name(), 'email' => fake()->unique()->safeEmail(), 'email_verified_at' => now(), 'phone' => fake()->phoneNumber(), 'password' => static::$password ??= Hash::make('password'), 'remember_token' => Str::random(10), 'is_active' => true];
    }
}
