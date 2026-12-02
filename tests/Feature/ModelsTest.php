<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMoveKind;
use App\Enums\Who;
use App\Models\Admin;
use App\Models\Coupon;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Stock;
use App\Models\StockMove;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_casts_and_relations(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer, 'customer')->create(['who' => Who::Gents])->fresh();

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $order->id);
        $this->assertSame(Who::Gents, $order->who);
        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertSame(PaymentMethod::Counter, $order->payment_method);
        $this->assertSame(PaymentStatus::Due, $order->payment_status);
        $this->assertSame('Asia/Kolkata', $order->soak_start->timezoneName);
        $this->assertSame(6, (int) $order->soak_start->diffInHours($order->pickup_at));
        $this->assertTrue($order->store->is(Store::find($order->store_id)));
        $this->assertSame($order->shade_id, $order->shade->id);
        $this->assertSame($order->size_id, $order->size->id);
        $this->assertTrue($customer->orders()->whereKey($order->id)->exists());
        $this->assertTrue($order->isActive());
    }

    public function test_awaiting_payment_only_for_unpaid_online_orders(): void
    {
        $online = Order::factory()->make(['payment_method' => PaymentMethod::Online]);
        $this->assertTrue($online->awaitingPayment());

        $online->payment_status = PaymentStatus::Paid;
        $this->assertFalse($online->awaitingPayment());

        $cancelled = Order::factory()->make(['payment_method' => PaymentMethod::Online, 'status' => OrderStatus::Cancelled]);
        $this->assertFalse($cancelled->awaitingPayment());

        $this->assertFalse(Order::factory()->make()->awaitingPayment()); // counter
    }

    public function test_active_scope_and_store_admin_visibility(): void
    {
        $a = Store::factory()->create();
        $b = Store::factory()->create();
        Order::factory()->for($a)->create();
        Order::factory()->for($a)->create(['status' => OrderStatus::Collected]);
        Order::factory()->for($b)->create(['status' => OrderStatus::Ready]);

        $this->assertSame(2, Order::query()->active()->count());

        $owner = new Admin(['store_id' => null]);
        $storeAdmin = new Admin(['store_id' => $a->id]);
        $this->assertSame(3, Order::query()->visibleTo($owner)->count());
        $this->assertSame(2, Order::query()->visibleTo($storeAdmin)->count());
    }

    public function test_coupon_codes_are_case_insensitive(): void
    {
        Coupon::factory()->create(['code' => ' save50 ', 'discount_type' => DiscountType::Percent]);
        Coupon::factory()->create(['code' => 'OLD10', 'active' => false]);

        $this->assertSame('SAVE50', Coupon::findByCode('Save50')->code);
        $this->assertSame(DiscountType::Percent, Coupon::findByCode('save50')->discount_type);
        $this->assertNull(Coupon::findByCode('old10'));
        $this->assertNull(Coupon::findByCode(''));
    }

    public function test_stock_and_moves(): void
    {
        $order = Order::factory()->create();
        $row = Stock::create(['location' => $order->store_id, 'size_id' => $order->size_id, 'qty' => 2, 'low_at' => 2]);

        $this->assertTrue($row->isLow());
        $this->assertSame($order->store->name, $row->placeName());
        $this->assertSame('Main stock', (new Stock(['location' => Stock::MAIN]))->placeName());

        $move = StockMove::create([
            'kind' => StockMoveKind::Use, 'size_id' => $order->size_id, 'qty' => 1,
            'from_location' => $order->store_id, 'order_id' => $order->id,
        ])->fresh();

        $this->assertSame(StockMoveKind::Use, $move->kind);
        $this->assertNotNull($move->created_at);
        $this->assertTrue($order->stockMoves()->whereKey($move->id)->exists());
    }

    public function test_customer_profile(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['full_name' => 'Lakshmi', 'phone' => '9876543210', 'gender' => Who::Ladies]);

        $profile = CustomerProfile::find($user->id);
        $this->assertSame(Who::Ladies, $profile->gender);
        $this->assertFalse($user->isAdmin());
    }
}
