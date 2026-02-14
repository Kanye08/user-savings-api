<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected static string $password = 'User@123';

    public function definition(): array
    {
        return [
            'first_name'        => $this->faker->firstName(),
            'last_name'         => $this->faker->lastName(),
            'email'             => $this->faker->unique()->safeEmail(),
            'phone'             => $this->faker->unique()->numerify('+234801#######'),
            'password'          => Hash::make(static::$password),
            'role'              => 'user',
            'status'            => 'active',
            'email_verified_at' => now(),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }

    public function superAdmin(): static
    {
        return $this->state(['role' => 'super_admin']);
    }

    public function suspended(): static
    {
        return $this->state(['status' => 'suspended']);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}