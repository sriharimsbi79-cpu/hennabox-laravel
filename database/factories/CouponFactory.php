<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'SAVE'.fake()->unique()->numberBetween(10, 9999),
            'discount_type' => DiscountType::Flat,
            'discount_value' => 50,
            'min_order' => 0,
            'active' => true,
        ];
    }
}
