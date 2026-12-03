<?php

namespace App\Services;

use App\Enums\DiscountType;
use App\Models\BoxSize;
use App\Models\Coupon;
use App\Support\Catalog;

/**
 * Order price. Same rules and messages as the old app (src/lib/catalog.ts verifyCoupon):
 *
 * - Subtotal = box price + in-store application fee (₹100) if chosen.
 * - Coupon: active code only; subtotal must reach its minimum order;
 *   flat = rupees off, percent = subtotal × percent ÷ 100 rounded to whole rupees;
 *   never more than the subtotal.
 * - Total = subtotal − discount.
 */
class Pricing
{
    /**
     * @return array{price: int, fee: int, subtotal: int, discount: int, total: int, coupon: ?string, couponValid: bool, couponMessage: ?string}
     */
    public static function quote(BoxSize $size, bool $applyService, ?string $couponCode = null): array
    {
        $fee = $applyService ? (int) config('hennabox.service_fee') : 0;
        $subtotal = $size->price + $fee;
        $check = filled($couponCode) ? self::checkCoupon($couponCode, $subtotal) : null;
        $discount = $check && $check['valid'] ? $check['discount'] : 0;

        return [
            'price' => $size->price,
            'fee' => $fee,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0, $subtotal - $discount),
            'coupon' => $check && $check['valid'] ? $check['code'] : null,
            'couponValid' => (bool) ($check['valid'] ?? false),
            'couponMessage' => $check['message'] ?? null,
        ];
    }

    /** @return array{valid: bool, discount: int, message: string, code: string} */
    public static function checkCoupon(?string $code, int $subtotal): array
    {
        $clean = strtoupper(trim((string) $code));
        if ($clean === '') {
            return ['valid' => false, 'discount' => 0, 'message' => 'Enter a coupon code', 'code' => ''];
        }

        $coupon = Coupon::findByCode($clean);
        if (! $coupon) {
            return ['valid' => false, 'discount' => 0, 'message' => 'Invalid or expired coupon code', 'code' => $clean];
        }
        if ($subtotal < $coupon->min_order) {
            return ['valid' => false, 'discount' => 0, 'message' => "Minimum order is ₹{$coupon->min_order} for this coupon", 'code' => $clean];
        }

        $raw = $coupon->discount_type === DiscountType::Flat
            ? $coupon->discount_value
            : (int) round($subtotal * $coupon->discount_value / 100);
        $discount = min($raw, $subtotal);

        return ['valid' => true, 'discount' => $discount, 'message' => 'Coupon applied! Saved '.Catalog::rupees($discount), 'code' => $clean];
    }
}
