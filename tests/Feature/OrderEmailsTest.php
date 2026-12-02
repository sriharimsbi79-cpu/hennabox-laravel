<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Mail\OrderConfirmed;
use App\Mail\OrderReady;
use App\Models\Admin;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderMailer;
use Database\Seeders\CatalogSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    private function order(array $attrs = []): Order
    {
        return Order::factory()->create($attrs + [
            'ref' => 'HB-1A2B3C', 'customer_name' => 'Lakshmi', 'shade_id' => 'Dark Brown', 'size_id' => 'Medium', 'store_id' => 'siva-saloon',
        ]);
    }

    private function owner(): User
    {
        $u = User::factory()->create();
        Admin::create(['user_id' => $u->id, 'store_id' => null]);

        return $u;
    }

    public function test_marking_ready_emails_a_signed_in_customer(): void
    {
        Mail::fake();
        $customer = User::factory()->create(['email' => 'lakshmi@example.com']);
        $order = $this->order(['customer_id' => $customer->id, 'status' => OrderStatus::Soaking]);

        $this->actingAs($this->owner())->post("/admin/orders/{$order->id}/advance")->assertSessionHas('status', 'Marked ready for pickup.');

        Mail::assertQueued(OrderReady::class, fn (OrderReady $m) => $m->hasTo('lakshmi@example.com') && $m->order->is($order));
        Mail::assertQueuedCount(1);
    }

    public function test_guest_orders_get_no_email(): void
    {
        Mail::fake();
        $order = $this->order(['status' => OrderStatus::Soaking]);

        $this->actingAs($this->owner())->post("/admin/orders/{$order->id}/advance")->assertSessionHas('status');
        app(OrderMailer::class)->placed($order);

        Mail::assertNothingQueued();
    }

    public function test_order_placed_email(): void
    {
        Mail::fake();
        $customer = User::factory()->create(['email' => 'lakshmi@example.com']);
        $order = $this->order(['customer_id' => $customer->id]);

        app(OrderMailer::class)->placed($order);

        Mail::assertQueued(OrderConfirmed::class, fn (OrderConfirmed $m) => $m->hasTo('lakshmi@example.com'));
    }

    public function test_email_contents(): void
    {
        $order = $this->order(['pickup_at' => now()->setDate(2026, 12, 4)->setTime(19, 0), 'use_by' => now()->setDate(2026, 12, 5)->setTime(1, 0)]);

        $confirmed = new OrderConfirmed($order);
        $confirmed->assertHasSubject('Your Henna Box order HB-1A2B3C');
        $confirmed->assertSeeInHtml('Thank you, Lakshmi!');
        $confirmed->assertSeeInHtml('Fri, 4 Dec, 7:00 PM');
        $confirmed->assertSeeInHtml('Siva Saloon Shop');
        $confirmed->assertSeeInHtml(route('track', ['ref' => 'HB-1A2B3C']), false);

        $ready = new OrderReady($order);
        $ready->assertHasSubject('Your henna is ready to collect (HB-1A2B3C)');
        $ready->assertSeeInHtml('Your henna is ready');
        $ready->assertSeeInHtml('Sat, 5 Dec, 1:00 AM');
        $ready->assertSeeInHtml('Directions to the store');
    }

    public function test_password_reset_email_uses_henna_box_design(): void
    {
        $user = User::factory()->create(['email' => 'owner@hennabox.shop']);
        $mail = (new ResetPassword('token-123'))->toMail($user);

        $this->assertSame('Henna Box admin: set a new password', $mail->subject);
        $html = (string) $mail->render();
        $this->assertStringContainsString('Set a new password', $html);
        $this->assertStringContainsString('/admin/reset-password/token-123?email=owner%40hennabox.shop', $html);
        $this->assertStringContainsString('60 minutes', $html);
    }
}
