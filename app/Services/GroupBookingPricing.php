<?php

namespace App\Services;

use InvalidArgumentException;

final class GroupBookingPricing
{
    /**
     * All amounts are integer paise. The caller must resolve prices and
     * coupon validity from trusted server-side catalog/configuration.
     */
    public function quote(array $memberPrices, string $service, int $homeFee = 0, bool $validGroupCoupon = false): array
    {
        $count = count($memberPrices);
        if ($count < 1 || !in_array($service, ['store', 'home'], true) || $homeFee < 0) {
            throw new InvalidArgumentException('Invalid booking details.');
        }
        foreach ($memberPrices as $price) {
            if (!is_int($price) || $price < 0) {
                throw new InvalidArgumentException('Invalid member price.');
            }
        }
        if ($validGroupCoupon && $count === 1) {
            throw new InvalidArgumentException('Single-member bookings are not eligible for group coupons.');
        }
        $subtotal = array_sum($memberPrices);
        $rate = $validGroupCoupon ? match (true) {
            $count >= 4 => 15,
            $count === 3 => 12,
            $count === 2 => 10,
            default => 0,
        } : 0;
        $discount = intdiv($subtotal * $rate, 100);
        $fee = $service === 'home' ? $homeFee : 0;
        return [
            'members' => $count,
            'subtotal' => $subtotal,
            'discount_percent' => $rate,
            'discount' => $discount,
            'home_fee' => $fee,
            'total' => $subtotal - $discount + $fee,
        ];
    }
}
