<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolClassFactory extends Factory
{
    public function definition(): array
    {
        // e.g., "Form 1A", "Grade 4B"
        return [
            'name' => 'Form ' . fake()->numberBetween(1, 4) . fake()->randomElement(['A', 'B', 'C']),
        ];
    }
}