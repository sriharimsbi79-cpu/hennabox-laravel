<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Who;
use App\Http\Controllers\OrderController;
use App\Mail\OrderConfirmed;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Services\Pricing;
use App\Support\RecentOrders;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00', 'Asia/Kolkata'));
        Mail::fake();
    }

    private function form(array $over = []): array
    {
        return $over + [
            'who' => 'Ladies', 'shade' => 'Dark Brown', 'size' => 'Medium', 'apply_service' => '0',
            'store' => 'siva-saloon', 'soak_hours' => '6', 'name' => 'Lakshmi', 'phone' => '+91 98765 43210',
            'payment' => 'counter', 'coupon' => '',
        ];
    }

    public function test_order_page_for_guests(): void
    {
        $this->get('/order')->assertOk()
            ->assertSee('Order your fresh henna box')
            ->assertSee('Natural Brown')->assertSee('₹549')->assertSee('Siva Saloon Shop')
            ->assertSee('Thu, 3 Dec, 5:00 PM') // 6-hour soak ready time
            ->assertSee('Sign in with Google to order')
            ->assertSee('Coming soon'); // online payment off until Razorpay keys are set
    }

    public function test_shade_from_home_page_opens_box_step(): void
    {
        $this->get('/order?shade=Maroon')->assertOk()->assertSee('Step <span x-text="step">2</span>', false);
        $this->get('/order?shade=Nope')->assertOk()->assertSee('Step <span x-text="step">1</span>', false);
    }

    public function test_guest_signs_in_first_and_choices_are_kept(): void
    {
        $this->post('/order', $this->form())
            ->assertRedirect('/auth/google')
            ->assertSessionHas(OrderController::DRAFT, fn ($d) => $d['shade'] === 'Dark Brown' && $d['phone'] === '9876543210')
            ->assertSessionHas('url.intended', route('order'));
        $this->assertSame(0, Order::count());

        $user = User::factory()->create();
        $this->actingAs($user)->withSession([OrderController::DRAFT => ['shade' => 'Maroon', 'store' => 'ramesh-store'] + $this->form()])
            ->get('/order')->assertOk()
            ->assertSee('You are signed in. Check your details and place your order.')
            ->assertSee('Step <span x-text="step">4</span>', false)
            ->assertSee('Place order');
    }

    public function test_place_order_works_out_price_and_times_on_the_server(): void
    {
        $user = User::factory()->create(['email' => 'lakshmi@example.com']);
        Coupon::create(['code' => 'WELCOME10', 'discount_type' => DiscountType::Percent, 'discount_value' => 10, 'min_order' => 300]);

        $response = $this->actingAs($user)->post('/order', $this->form([
            'apply_service' => '1', 'coupon' => ' welcome10 ', 'total' => '1', 'soak_start' => '2000-01-01',
        ]));

        $order = Order::sole();
        $response->assertRedirect(route('order.ticket', $order->ref))
            ->assertCookie(RecentOrders::COOKIE, json_encode(['phone' => '9876543210', 'refs' => [$order->ref]]));

        $this->assertMatchesRegularExpression('/^HB-[A-Z0-9]{6}$/', $order->ref);
        $this->assertSame($user->id, $order->customer_id);
        $this->assertSame('9876543210', $order->phone);
        $this->assertSame(Who::Ladies, $order->who);
        $this->assertSame(200, $order->grams);
        $this->assertSame(100, $order->service_fee);
        $this->assertSame('WELCOME10', $order->coupon_code);
        $this->assertSame(45, $order->discount);          // 10% of 449, rounded
        $this->assertSame(404, $order->total);            // 349 + 100 - 45
        $this->assertSame('2026-12-03 11:00', $order->soak_start->format('Y-m-d H:i'));
        $this->assertSame('2026-12-03 17:00', $order->pickup_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-03 23:00', $order->use_by->format('Y-m-d H:i'));
        $this->assertSame(PaymentMethod::Counter, $order->payment_method);
        $this->assertSame(PaymentStatus::Due, $order->payment_status);
        $this->assertSame(OrderStatus::New, $order->status);

        // First order fills the account details.
        $this->assertSame('Lakshmi', $user->fresh()->profile->full_name);
        $this->assertSame('9876543210', $user->fresh()->profile->phone);

        Mail::assertQueued(OrderConfirmed::class, fn ($m) => $m->hasTo('lakshmi@example.com'));
    }

    public function test_ticket_shows_the_order_and_whatsapp_text(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/order', $this->form());
        $order = Order::sole();

        $page = $this->actingAs($user)->get("/order/{$order->ref}")->assertOk()
            ->assertSee('Your fresh henna box is ordered')
            ->assertSee($order->ref)
            ->assertSeeInOrder(['Shade', 'Dark Brown', 'Box', 'Medium · 200 g', 'Service', 'Takeaway box only', 'Store', 'Siva Saloon Shop — Near Rural Police Station, Chilakaluripet 522616'])
            ->assertSeeInOrder(['Ready for pickup', 'Thu, 3 Dec, 5:00 PM', 'Collect by', 'Thu, 3 Dec, 11:00 PM', 'Payment', 'Pay at counter', 'Total', '₹349']);

        $text = OrderController::ticketText($order->fresh()->load('store'));
        $this->assertStringStartsWith("Henna Box takeaway order {$order->ref}\nOrdered on: Thu, 3 Dec, 10:00 AM\nFor: Ladies\nName: Lakshmi\nPhone: +91 98765 43210", $text);
        $page->assertSee('wa.me/917993875280?text='.rawurlencode($text), false);

        $this->actingAs(User::factory()->create())->get("/order/{$order->ref}")->assertNotFound();
        auth()->logout();
        $this->get("/order/{$order->ref}")->assertRedirect('/auth');
    }

    public function test_wrong_or_closed_choices_are_refused(): void
    {
        $user = User::factory()->create();
        Store::query()->whereKey('ramesh-store')->update(['active' => false]);

        $this->actingAs($user)->from('/order')->post('/order', $this->form(['store' => 'ramesh-store']))
            ->assertRedirect('/order')->assertSessionHasErrors(['submit' => 'This store is not taking orders now. Please choose another.']);
        $this->actingAs($user)->from('/order')->post('/order', $this->form(['shade' => 'Purple']))
            ->assertSessionHasErrors(['submit' => 'This shade is not available now. Please choose another.']);
        $this->actingAs($user)->from('/order')->post('/order', $this->form(['coupon' => 'NOPE']))
            ->assertSessionHasErrors(['coupon' => 'Invalid or expired coupon code']);
        $this->actingAs($user)->from('/order')->post('/order', $this->form(['payment' => 'online']))
            ->assertSessionHasErrors(['payment' => 'Online payment is not available yet. Please choose Pay at counter.']);
        $this->actingAs($user)->from('/order')->post('/order', $this->form(['soak_hours' => '4', 'name' => 'A']))
            ->assertSessionHasErrors(['soak_hours' => 'Choose a soak time.', 'name' => 'Please enter your name.']);
        $this->actingAs($user)->from('/order')->post('/order', $this->form(['phone' => '12345']))
            ->assertSessionHasErrors(['phone' => 'Enter a valid 10-digit mobile number.']);

        $this->assertSame(0, Order::count());
    }

    public function test_errors_reopen_the_right_step(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from('/order')->post('/order', $this->form(['phone' => '123']));
        $this->actingAs($user)->get('/order')->assertSee('Step <span x-text="step">4</span>', false);

        $this->actingAs($user)->from('/order')->post('/order', $this->form(['shade' => '']));
        $this->actingAs($user)->get('/order')->assertSee('Step <span x-text="step">1</span>', false);
    }

    public function test_coupon_check_and_rules(): void
    {
        Coupon::create(['code' => 'FLAT50', 'discount_type' => DiscountType::Flat, 'discount_value' => 50]);
        Coupon::create(['code' => 'BIG', 'discount_type' => DiscountType::Flat, 'discount_value' => 5000]);
        Coupon::create(['code' => 'MIN500', 'discount_type' => DiscountType::Percent, 'discount_value' => 15, 'min_order' => 500]);
        Coupon::create(['code' => 'OFF', 'discount_type' => DiscountType::Flat, 'discount_value' => 50, 'active' => false]);

        $this->postJson('/order/coupon', ['code' => 'flat50', 'size' => 'Medium'])
            ->assertExactJson(['valid' => true, 'discount' => 50, 'message' => 'Coupon applied! Saved ₹50', 'code' => 'FLAT50']);
        $this->postJson('/order/coupon', ['code' => 'MIN500', 'size' => 'Medium', 'apply_service' => true])
            ->assertJson(['valid' => false, 'message' => 'Minimum order is ₹500 for this coupon']);
        $this->postJson('/order/coupon', ['code' => 'MIN500', 'size' => 'Large'])
            ->assertJson(['valid' => true, 'discount' => 82]); // 15% of 549 = 82.35
        $this->postJson('/order/coupon', ['code' => 'OFF', 'size' => 'Medium'])
            ->assertJson(['valid' => false, 'message' => 'Invalid or expired coupon code']);

        $q = Pricing::quote(\App\Models\BoxSize::find('Small'), false, 'BIG');
        $this->assertSame(199, $q['discount']); // never more than the price
        $this->assertSame(0, $q['total']);
    }
}
