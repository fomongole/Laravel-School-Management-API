<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolYearFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->numberBetween(2020, 2025);
        return [
            'name' => "{$year}/" . ($year + 1),
            'start_date' => "{$year}-09-01",
            'end_date' => ($year + 1) . "-06-30",
            'is_active' => true,
        ];
    }
}