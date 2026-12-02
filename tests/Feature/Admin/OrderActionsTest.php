<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMoveKind;
use App\Models\Stock;
use App\Models\StockMove;

class OrderActionsTest extends AdminTestCase
{
    public function test_order_moves_along_and_soaking_uses_a_box(): void
    {
        $owner = $this->owner();
        Stock::create(['location' => 'siva-saloon', 'size_id' => 'Medium', 'qty' => 5]);
        $o = $this->order();

        $this->actingAs($owner)->from('/admin/orders')->post("/admin/orders/{$o->id}/advance")
            ->assertRedirect('/admin/orders')->assertSessionHas('status', 'Soaking started. One box used from stock.');
        $this->assertSame(OrderStatus::Soaking, $o->fresh()->status);
        $this->assertSame(4, Stock::where('location', 'siva-saloon')->where('size_id', 'Medium')->value('qty'));
        $move = StockMove::sole();
        $this->assertSame(StockMoveKind::Use, $move->kind);
        $this->assertSame($o->id, $move->order_id);
        $this->assertSame($owner->id, $move->by_user);

        $this->actingAs($owner)->post("/admin/orders/{$o->id}/advance")->assertSessionHas('status', 'Marked ready for pickup.');
        $this->actingAs($owner)->post("/admin/orders/{$o->id}/advance")->assertSessionHas('status', 'Marked collected.');
        $this->assertSame(OrderStatus::Collected, $o->fresh()->status);

        $this->actingAs($owner)->post("/admin/orders/{$o->id}/advance")->assertSessionHas('error', 'This order is already Collected.');
        $this->assertSame(1, StockMove::count());
    }

    public function test_soaking_a_store_with_no_count_goes_below_zero_not_blocked(): void
    {
        $o = $this->order();
        $this->actingAs($this->owner())->post("/admin/orders/{$o->id}/advance")->assertSessionHas('status');

        $row = Stock::where('location', 'siva-saloon')->where('size_id', 'Medium')->sole();
        $this->assertSame(-1, $row->qty);
        $this->actingAs(\App\Models\User::first())->get('/admin/stock')->assertSee('count is off');
    }

    public function test_unpaid_online_order_cannot_start_soaking(): void
    {
        $o = $this->order(['payment_method' => PaymentMethod::Online]);

        $this->actingAs($this->owner())->post("/admin/orders/{$o->id}/advance")
            ->assertSessionHas('error', 'Waiting for payment. Start soaking after the customer pays online.');
        $this->assertSame(OrderStatus::New, $o->fresh()->status);
        $this->assertSame(0, StockMove::count());
    }

    public function test_cancel_sets_refund_or_no_payment(): void
    {
        $owner = $this->owner();
        $paid = $this->order(['payment_method' => PaymentMethod::Online, 'payment_status' => PaymentStatus::Paid]);
        $due = $this->order();

        $this->actingAs($owner)->post("/admin/orders/{$paid->id}/cancel")
            ->assertSessionHas('status', 'Order cancelled. Refund the customer, then mark it refunded on Payments.');
        $this->assertSame(OrderStatus::Cancelled, $paid->fresh()->status);
        $this->assertSame(PaymentStatus::RefundDue, $paid->fresh()->payment_status);

        $this->actingAs($owner)->post("/admin/orders/{$due->id}/cancel")->assertSessionHas('status', 'Order cancelled.');
        $this->assertSame(PaymentStatus::Void, $due->fresh()->payment_status);

        $this->actingAs($owner)->post("/admin/orders/{$due->id}/cancel")->assertSessionHas('error', 'This order is already Cancelled.');

        $this->actingAs($owner)->post("/admin/orders/{$paid->id}/refunded")->assertSessionHas('status', 'Marked refunded.');
        $this->assertSame(PaymentStatus::Refunded, $paid->fresh()->payment_status);
    }

    public function test_mark_paid_only_for_unpaid_counter_orders(): void
    {
        $owner = $this->owner();
        $counter = $this->order();
        $online = $this->order(['payment_method' => PaymentMethod::Online]);

        $this->actingAs($owner)->post("/admin/orders/{$counter->id}/paid")->assertSessionHas('status', 'Payment recorded.');
        $this->assertSame(PaymentStatus::Paid, $counter->fresh()->payment_status);

        $this->actingAs($owner)->post("/admin/orders/{$online->id}/paid")->assertSessionHas('error', 'Only an unpaid counter order can be marked paid.');
        $this->actingAs($owner)->post("/admin/orders/{$counter->id}/refunded")->assertSessionHas('error');
    }

    public function test_store_staff_only_touch_their_own_store(): void
    {
        $staff = $this->storeAdmin('siva-saloon');
        $mine = $this->order();
        $other = $this->order(['store_id' => 'ramesh-store']);

        $this->actingAs($staff)->post("/admin/orders/{$other->id}/advance")->assertForbidden();
        $this->actingAs($staff)->post("/admin/orders/{$other->id}/cancel")->assertForbidden();
        $this->assertSame(OrderStatus::New, $other->fresh()->status);

        $this->actingAs($staff)->post("/admin/orders/{$mine->id}/advance")->assertSessionHas('status');

        $this->actingAs($staff)->get('/admin/orders?status=all')
            ->assertSee($mine->ref)->assertDontSee($other->ref);
    }
}
