<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Carbon\CarbonInterface;

/** Words the customer sees about an order. Same wording as the old app (src/lib/tracking.ts). */
class TrackingText
{
    public const STEPS = ['Received', 'Soaking', 'Ready', 'Collected'];

    /** "Thu, 4 Dec, 7:00 PM" */
    public static function when(CarbonInterface $t): string
    {
        return $t->format('D, j M, g:i A');
    }

    /** Index into STEPS for the progress bar; -1 for a cancelled order. */
    public static function step(Order $o): int
    {
        return match ($o->status) {
            OrderStatus::New => 0,
            OrderStatus::Soaking => 1,
            OrderStatus::Ready => 2,
            OrderStatus::Collected => 3,
            OrderStatus::Cancelled => -1,
        };
    }

    /** @return array{title: string, detail: string} */
    public static function status(Order $o, CarbonInterface $now): array
    {
        if ($o->status === OrderStatus::Cancelled) {
            $money = match ($o->payment_status) {
                PaymentStatus::RefundDue => ' Your online payment will be refunded.',
                PaymentStatus::Refunded => ' Your payment has been refunded.',
                default => '',
            };

            return ['title' => 'Order cancelled', 'detail' => 'This order was cancelled.'.$money];
        }

        if ($o->status === OrderStatus::Collected) {
            return ['title' => 'Collected', 'detail' => 'Thank you! Enjoy your henna.'];
        }

        if ($o->awaitingPayment()) {
            return ['title' => 'Waiting for payment', 'detail' => 'Pay online to confirm. We start soaking only after payment.'];
        }

        if ($o->status === OrderStatus::Ready) {
            return $now->lt($o->use_by)
                ? ['title' => 'Ready to collect', 'detail' => 'Collect before '.self::when($o->use_by).'.']
                : ['title' => 'Ready at the store', 'detail' => 'Collect-by time was '.self::when($o->use_by).'. Please contact the store.'];
        }

        if ($o->status === OrderStatus::Soaking) {
            return ['title' => 'Soaking now', 'detail' => 'Ready for pickup at '.self::when($o->pickup_at).'.'];
        }

        return $now->lt($o->soak_start)
            ? ['title' => 'Order received', 'detail' => 'Soaking starts '.self::when($o->soak_start).'. Ready at '.self::when($o->pickup_at).'.']
            : ['title' => 'Order received', 'detail' => 'The store will start soaking soon. Ready around '.self::when($o->pickup_at).'.'];
    }

    public static function payment(Order $o): string
    {
        if ($o->payment_method === PaymentMethod::Counter) {
            return match ($o->payment_status) {
                PaymentStatus::Paid => 'Paid at counter',
                PaymentStatus::Void => 'No payment',
                default => 'Pay at counter when you collect',
            };
        }

        return match ($o->payment_status) {
            PaymentStatus::Paid => 'Paid online',
            PaymentStatus::Due => 'Not paid yet',
            PaymentStatus::RefundDue => 'Refund in progress',
            PaymentStatus::Refunded => 'Refunded',
            default => 'No payment',
        };
    }

    /** Directions to the order's store. */
    public static function mapsUrl(Order $o): string
    {
        $store = $o->store;

        return Catalog::mapsUrl([
            'name' => $store->name, 'address' => $store->address, 'town' => $store->town,
            'pincode' => $store->pincode, 'maps_url' => $store->maps_url,
        ]);
    }
}
