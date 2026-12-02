<?php

namespace Database\Factories;

use App\Models\Shade;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shade> */
class ShadeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id' => fake()->unique()->colorName().' Henna',
            'note' => fake()->words(2, true),
            'hex' => fake()->hexColor(),
            'active' => true,
            'sort' => 0,
        ];
    }
}
