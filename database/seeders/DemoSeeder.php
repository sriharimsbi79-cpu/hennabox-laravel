<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Who;
use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Services\SoakSchedule;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/**
 * Pretend data for trying the site on a computer or for screenshots.
 * NEVER run on the live site:  php artisan db:seed --class=DemoSeeder
 *
 * Logins (password "demo-password"):
 *   owner@demo.test     owner admin
 *   siva@demo.test      store staff, Siva Saloon Shop
 *   lakshmi@demo.test   customer with orders (sign in at /admin/login, then open /account)
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder does not run on the live site.');

            return;
        }

        $this->call(CatalogSeeder::class);

        $owner = $this->user('owner@demo.test', 'Srihari');
        Admin::query()->updateOrCreate(['user_id' => $owner->id], ['store_id' => null]);
        $staff = $this->user('siva@demo.test', 'Siva');
        Admin::query()->updateOrCreate(['user_id' => $staff->id], ['store_id' => 'siva-saloon']);
        $customer = $this->user('lakshmi@demo.test', 'Lakshmi Devi');
        $customer->profile()->updateOrCreate([], ['full_name' => 'Lakshmi Devi', 'phone' => '9876543210', 'gender' => Who::Ladies]);

        Coupon::query()->firstOrCreate(['code' => 'WELCOME50'], ['discount_type' => DiscountType::Flat, 'discount_value' => 50, 'min_order' => 0, 'active' => true]);

        $stock = app(StockService::class);
        foreach (['Small' => 40, 'Medium' => 60, 'Large' => 25] as $size => $n) {
            $stock->add($size, $n, 'Demo delivery', $owner);
            $stock->send($size, 'siva-saloon', 12, null, $owner);
            $stock->send($size, 'ramesh-store', 8, null, $owner);
        }
        $stock->adjust('amrutha-kiran', 'Small', 3, 'counted', $owner);

        $o = fn (array $a) => $this->order($a);
        // Waiting to soak (one due now), soaking, ready, collected, cancelled, unpaid online.
        $o(['ref' => 'HB-DEMO01', 'customer_name' => 'Lakshmi Devi', 'phone' => '9876543210', 'customer_id' => $customer->id, 'shade_id' => 'Dark Brown', 'size_id' => 'Medium', 'soak_hours' => 6, 'status' => OrderStatus::Soaking, 'ago' => 3]);
        $o(['ref' => 'HB-DEMO02', 'customer_name' => 'Ravi Kumar', 'phone' => '9123456780', 'who' => Who::Gents, 'shade_id' => 'Jet Black', 'size_id' => 'Small', 'soak_hours' => 5, 'status' => OrderStatus::New, 'ago' => 2]); // soak start already passed
        $o(['ref' => 'HB-DEMO03', 'customer_name' => 'Anitha', 'phone' => '9988776655', 'shade_id' => 'Dark Brown', 'size_id' => 'Large', 'soak_hours' => 6, 'status' => OrderStatus::New, 'ago' => 0, 'store_id' => 'ramesh-store', 'apply_service' => true]);
        $o(['ref' => 'HB-DEMO04', 'customer_name' => 'Bhavani', 'phone' => '9000011111', 'shade_id' => 'Maroon', 'size_id' => 'Medium', 'soak_hours' => 8, 'status' => OrderStatus::Ready, 'ago' => 9]);
        $o(['ref' => 'HB-DEMO05', 'customer_name' => 'Chandra', 'phone' => '9000022222', 'shade_id' => 'Natural Brown', 'size_id' => 'Small', 'soak_hours' => 6, 'status' => OrderStatus::Collected, 'payment_status' => PaymentStatus::Paid, 'ago' => 20]);
        $o(['ref' => 'HB-DEMO06', 'customer_name' => 'Lakshmi Devi', 'phone' => '9876543210', 'customer_id' => $customer->id, 'shade_id' => 'Burgundy', 'size_id' => 'Large', 'soak_hours' => 7, 'status' => OrderStatus::Collected, 'payment_status' => PaymentStatus::Paid, 'ago' => 72, 'coupon_code' => 'WELCOME50', 'discount' => 50]);
        $o(['ref' => 'HB-DEMO07', 'customer_name' => 'Deepa', 'phone' => '9000033333', 'shade_id' => 'Rust Red', 'size_id' => 'Medium', 'soak_hours' => 6, 'status' => OrderStatus::Cancelled, 'payment_status' => PaymentStatus::RefundDue, 'payment_method' => PaymentMethod::Online, 'ago' => 30]);
        $o(['ref' => 'HB-DEMO08', 'customer_name' => 'Kiran', 'phone' => '9000044444', 'who' => Who::Gents, 'shade_id' => 'Natural Brown', 'size_id' => 'Medium', 'soak_hours' => 10, 'status' => OrderStatus::New, 'payment_method' => PaymentMethod::Online, 'ago' => 0, 'store_id' => 'amrutha-kiran']);
    }

    private function user(string $email, string $name): User
    {
        return User::query()->updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'demo-password']);
    }

    /** An order placed `ago` hours before now, with times from the real soak rules. */
    private function order(array $a): void
    {
        $placed = now()->subHours($a['ago'] ?? 0)->subMinutes(10);
        $times = SoakSchedule::for($placed, $a['soak_hours']);
        $prices = ['Small' => [100, 199], 'Medium' => [200, 349], 'Large' => [350, 549]];
        [$grams, $price] = $prices[$a['size_id']];
        $fee = ! empty($a['apply_service']) ? 100 : 0;
        unset($a['ago']);

        $order = Order::query()->firstOrNew(['ref' => $a['ref']]);
        $order->forceFill($a + [
            'who' => Who::Ladies,
            'store_id' => 'siva-saloon',
            'grams' => $grams,
            'soak_start' => $times['soak_start'],
            'pickup_at' => $times['pickup_at'],
            'use_by' => $times['use_by'],
            'apply_service' => false,
            'service_fee' => $fee,
            'discount' => 0,
            'payment_method' => PaymentMethod::Counter,
            'payment_status' => PaymentStatus::Due,
        ]);
        $order->total = $price + $fee - $order->discount;
        $order->created_at = $placed;
        $order->save();
    }
}
