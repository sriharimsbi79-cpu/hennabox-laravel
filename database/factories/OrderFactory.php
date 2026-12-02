<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Who;
use App\Models\BoxSize;
use App\Models\Order;
use App\Models\Shade;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Test orders only. Real orders come from the order service, which works out
 * prices and times; this factory just fills plausible values.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $soakStart = now()->addHour()->startOfHour();

        return [
            'ref' => 'HB-'.strtoupper(Str::random(6)),
            'customer_id' => null,
            'customer_name' => fake()->name(),
            'phone' => '9'.fake()->numerify('#########'),
            'who' => Who::Ladies,
            'shade_id' => Shade::factory(),
            'size_id' => BoxSize::factory(),
            'grams' => 200,
            'store_id' => Store::factory(),
            'soak_hours' => 6,
            'soak_start' => $soakStart,
            'pickup_at' => $soakStart->copy()->addHours(6),
            'use_by' => $soakStart->copy()->addHours(12),
            'apply_service' => false,
            'service_fee' => 0,
            'coupon_code' => null,
            'discount' => 0,
            'total' => 349,
            'payment_method' => PaymentMethod::Counter,
            'payment_status' => PaymentStatus::Due,
            'status' => OrderStatus::New,
        ];
    }
}
