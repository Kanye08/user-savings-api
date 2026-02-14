<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonalSavingsFactory extends Factory
{
    public function definition(): array
    {
        $targetAmount = $this->faker->numberBetween(50000, 5000000);
        $currentAmount = $this->faker->numberBetween(0, $targetAmount);

        return [
            'user_id'             => User::factory(),
            'title'               => $this->faker->randomElement([
                'Emergency Fund', 'Holiday Trip', 'New Laptop', 'House Rent',
                'Car Purchase', 'School Fees', 'Wedding Fund', 'Business Capital',
            ]),
            'description'         => $this->faker->sentence(),
            'target_amount'       => $targetAmount,
            'current_amount'      => $currentAmount,
            'currency'            => 'NGN',
            'status'              => $this->faker->randomElement(['active', 'active', 'active', 'paused', 'completed']),
            'frequency'           => $this->faker->randomElement(['daily', 'weekly', 'monthly', 'one_time']),
            'contribution_amount' => $this->faker->numberBetween(1000, 50000),
            'start_date'          => now()->subMonths(rand(1, 6))->toDateString(),
            'target_date'         => now()->addMonths(rand(1, 24))->toDateString(),
            'auto_save'           => $this->faker->boolean(30),
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status'         => 'completed',
            'current_amount' => fn (array $attrs) => $attrs['target_amount'],
            'completed_at'   => now()->subDays(rand(1, 30))->toDateString(),
        ]);
    }
}