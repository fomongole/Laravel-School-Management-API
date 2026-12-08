<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SchoolFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company() . ' School';
        return [
            'name' => $name,
            'code' => strtoupper(Str::random(4)),
            'address' => fake()->address(),
        ];
    }
}