<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SubjectFactory extends Factory
{
    public function definition(): array
    {
        $subjects = ['Mathematics', 'English', 'Biology', 'Chemistry', 'Physics', 'History', 'Geography'];

        return [
            'name' => fake()->randomElement($subjects), // <-- Removed unique()
            'code' => strtoupper(fake()->unique()->lexify('???101')),
        ];
    }
}
