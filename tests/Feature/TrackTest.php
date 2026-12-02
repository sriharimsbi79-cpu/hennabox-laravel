<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\RecentOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $attrs = []): Order
    {
        return Order::factory()->create(['ref' => 'HB-1A2B3C', 'phone' => '9876543210'] + $attrs)->load('store');
    }

    private function recent(string $phone, array $refs): array
    {
        return [RecentOrders::COOKIE => json_encode(['phone' => $phone, 'refs' => $refs])];
    }

    public function test_finds_order_with_reference_and_phone_and_remembers_it(): void
    {
        $this->order();

        $this->post('/track', ['ref' => 'hb 1a2b3c', 'phone' => '+91 98765 43210'])
            ->assertRedirect('/track?ref=HB-1A2B3C')
            ->assertCookie(RecentOrders::COOKIE, json_encode(['phone' => '9876543210', 'refs' => ['HB-1A2B3C']]));
    }

    public function test_shows_order_when_this_browser_knows_the_phone(): void
    {
        $order = $this->order();

        $this->withCookies($this->recent('9876543210', ['HB-1A2B3C']))
            ->get('/track?ref=HB-1A2B3C')
            ->assertOk()
            ->assertSee('Order received')
            ->assertSee($order->store->name)
            ->assertSee('Collect by')
            ->assertSee('<meta http-equiv="refresh" content="60">', false);
    }

    public function test_latest_remembered_order_opens_by_default(): void
    {
        $this->order();

        $this->withCookies($this->recent('9876543210', ['HB-1A2B3C']))
            ->get('/track')->assertOk()->assertSee('Order received');
    }

    public function test_wrong_phone_finds_nothing(): void
    {
        $order = $this->order();

        $this->from('/track')->post('/track', ['ref' => 'HB-1A2B3C', 'phone' => '9000000000'])
            ->assertRedirect('/track')
            ->assertSessionHasErrors(['ref' => 'No order found. Check the reference and phone number.'])
            ->assertCookieMissing(RecentOrders::COOKIE);

        // A reference alone never shows the order.
        $this->get('/track?ref=HB-1A2B3C')->assertOk()->assertDontSee($order->store->name)->assertDontSee('Collect by');
    }

    public function test_invalid_input_messages(): void
    {
        $this->from('/track')->post('/track', ['ref' => '', 'phone' => ''])
            ->assertSessionHasErrors(['ref', 'phone']);
        $this->from('/track')->post('/track', ['ref' => 'HB-1A2B3C', 'phone' => '12345'])
            ->assertSessionHasErrors(['phone' => 'Enter the 10-digit mobile number used for the order.']);
    }

    public function test_signed_in_customer_sees_own_order_without_phone(): void
    {
        $user = User::factory()->create();
        $this->order(['customer_id' => $user->id]);

        $this->actingAs($user)->get('/track?ref=HB-1A2B3C')->assertOk()->assertSee('Order received');
        $this->actingAs(User::factory()->create())->get('/track?ref=HB-1A2B3C')->assertDontSee('Collect by');
    }

    public function test_status_wording(): void
    {
        $cookie = $this->recent('9876543210', ['HB-1A2B3C']);

        $o = $this->order(['status' => OrderStatus::Soaking]);
        $this->withCookies($cookie)->get('/track')->assertSee('Soaking now')->assertSee('Ready for pickup at');

        $o->update(['status' => OrderStatus::Ready, 'use_by' => now()->subHour()]);
        $this->withCookies($cookie)->get('/track')->assertSee('Ready at the store');

        $o->update(['status' => OrderStatus::Cancelled, 'payment_method' => PaymentMethod::Online, 'payment_status' => PaymentStatus::RefundDue]);
        $this->withCookies($cookie)->get('/track')->assertSee('Order cancelled')->assertSee('Your online payment will be refunded.')
            ->assertSee('Refund in progress')->assertDontSee('<meta http-equiv="refresh" content="60">', false);

        $o->update(['status' => OrderStatus::New, 'payment_status' => PaymentStatus::Due]);
        $this->withCookies($cookie)->get('/track')->assertSee('Waiting for payment')->assertSee('Payment pending');

        $o->update(['status' => OrderStatus::Collected, 'payment_method' => PaymentMethod::Counter, 'payment_status' => PaymentStatus::Paid]);
        $this->withCookies($cookie)->get('/track')->assertSee('Collected')->assertSee('Paid at counter');
    }

    public function test_lookups_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/track', ['ref' => 'HB-ZZZZZZ', 'phone' => '9876543210'])->assertRedirect();
        }
        $this->post('/track', ['ref' => 'HB-ZZZZZZ', 'phone' => '9876543210'])->assertStatus(429);
    }
}
