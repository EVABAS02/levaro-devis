<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class QuoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => 'DEV-' . $this->faker->unique()->numberBetween(1000, 9999),
            'amount' => $this->faker->numberBetween(50000, 2000000),
            'currency' => 'XOF',
            'status' => 'pending',
        ];
    }
}
