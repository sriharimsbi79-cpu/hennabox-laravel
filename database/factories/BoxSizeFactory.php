<?php

namespace Database\Factories;

use App\Models\BoxSize;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BoxSize> */
class BoxSizeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id' => 'Size '.fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->sentence(4),
            'grams' => 200,
            'price' => 349,
            'active' => true,
            'sort' => 0,
        ];
    }
}
