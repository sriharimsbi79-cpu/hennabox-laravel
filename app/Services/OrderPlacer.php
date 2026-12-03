<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Who;
use App\Exceptions\ActionRefused;
use App\Models\BoxSize;
use App\Models\Order;
use App\Models\Shade;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Places an order (the old place_order database function). Everything the
 * customer pays and every time is worked out here, never taken from the browser.
 */
class OrderPlacer
{
    public function __construct(private OrderMailer $mailer) {}

    /**
     * @param  array{name: string, phone: string, who: string, shade: string, size: string, store: string, soak_hours: int, payment: string, apply_service: bool, coupon: ?string}  $in  Already validated and cleaned
     */
    public function place(User $customer, array $in): Order
    {
        $shade = Shade::query()->whereKey($in['shade'])->where('active', true)->first()
            ?? throw new ActionRefused('This shade is not available now. Please choose another.');
        $size = BoxSize::query()->whereKey($in['size'])->where('active', true)->first()
            ?? throw new ActionRefused('This box size is not available now. Please choose another.');
        $store = Store::query()->whereKey($in['store'])->where('active', true)->where('archived', false)->first()
            ?? throw new ActionRefused('This store is not taking orders now. Please choose another.');

        $quote = Pricing::quote($size, $in['apply_service'], $in['coupon']);
        if (filled($in['coupon']) && ! $quote['couponValid']) {
            throw new ActionRefused($quote['couponMessage']);
        }

        $times = SoakSchedule::for(now(), $in['soak_hours']);
        $online = $in['payment'] === PaymentMethod::Online->value;

        $order = $this->createWithUniqueRef([
            'customer_id' => $customer->id,
            'customer_name' => $in['name'],
            'phone' => $in['phone'],
            'who' => Who::from($in['who']),
            'shade_id' => $shade->id,
            'size_id' => $size->id,
            'grams' => $size->grams,
            'store_id' => $store->id,
            'soak_hours' => $in['soak_hours'],
            'soak_start' => $times['soak_start'],
            'pickup_at' => $times['pickup_at'],
            'use_by' => $times['use_by'],
            'apply_service' => $in['apply_service'],
            'service_fee' => $quote['fee'],
            'coupon_code' => $quote['coupon'],
            'discount' => $quote['discount'],
            'total' => $quote['total'],
            'payment_method' => $online ? PaymentMethod::Online : PaymentMethod::Counter,
            'payment_status' => PaymentStatus::Due,
            'status' => OrderStatus::New,
        ]);

        // First order: keep name, phone and Ladies / Gents on the account (as the old app did).
        $profile = $customer->profile()->firstOrNew();
        $profile->fill([
            'full_name' => $profile->full_name ?: $in['name'],
            'phone' => $profile->phone ?: $in['phone'],
            'gender' => $profile->gender ?? Who::from($in['who']),
        ])->save();

        $this->mailer->placed($order);

        return $order->load('store');
    }

    /** "HB-" + 6 letters / digits; tries again in the rare case it is taken. */
    private function createWithUniqueRef(array $attrs): Order
    {
        for ($try = 1; ; $try++) {
            $ref = 'HB-'.strtoupper(Str::random(6));
            if (! preg_match('/^HB-[A-Z0-9]{6}$/', $ref) || Order::query()->where('ref', $ref)->exists()) {
                continue;
            }
            try {
                return DB::transaction(fn () => Order::create($attrs + ['ref' => $ref]));
            } catch (QueryException $e) {
                if ($try >= 5) {
                    throw $e;
                }
            }
        }
    }
}
