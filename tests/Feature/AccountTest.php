<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Who;
use App\Models\Order;
use App\Models\User;
use App\Support\RecentOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/account')->assertRedirect('/auth');
    }

    public function test_signed_in_header_links_to_account(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertSee('My account')->assertDontSee('Sign in');
    }

    public function test_shows_account_orders_and_this_browsers_orders(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);
        $current = Order::factory()->create(['ref' => 'HB-CURRNT', 'customer_id' => $user->id, 'status' => OrderStatus::Soaking]);
        Order::factory()->create(['ref' => 'HB-OLDONE', 'customer_id' => $user->id, 'status' => OrderStatus::Collected, 'created_at' => now()->subWeek()]);
        Order::factory()->create(['ref' => 'HB-GUEST1', 'phone' => '9876543210']);
        Order::factory()->create(['ref' => 'HB-NOTME1', 'phone' => '9000000000']);

        $this->actingAs($user)
            ->withCookies([RecentOrders::COOKIE => json_encode(['phone' => '9876543210', 'refs' => ['HB-GUEST1', 'HB-NOTME1']])])
            ->get('/account')
            ->assertOk()
            ->assertSee('me@example.com')
            ->assertSee('Your current order')
            ->assertSee('Soaking now')
            ->assertSeeInOrder(['HB-GUEST1', 'HB-OLDONE'])
            ->assertSee('HB-CURRNT')
            ->assertDontSee('HB-NOTME1')
            ->assertSee($current->store->name);
    }

    public function test_empty_history(): void
    {
        $this->actingAs(User::factory()->create())->get('/account')->assertOk()->assertSee('No orders yet.');
    }

    public function test_save_details_and_add_matching_orders(): void
    {
        $user = User::factory()->create();
        $guest = Order::factory()->create(['ref' => 'HB-GUEST1', 'phone' => '9876543210']);
        $taken = Order::factory()->create(['ref' => 'HB-TAKEN1', 'phone' => '9876543210', 'customer_id' => User::factory()]);

        $this->actingAs($user)
            ->withCookies([RecentOrders::COOKIE => json_encode(['phone' => null, 'refs' => ['HB-GUEST1', 'HB-TAKEN1']])])
            ->post('/account/profile', ['full_name' => ' Lakshmi ', 'phone' => '+91 98765 43210', 'gender' => 'Ladies'])
            ->assertRedirect('/account')
            ->assertSessionHas('status', 'Details saved. 1 order added to your account.');

        $profile = $user->fresh()->profile;
        $this->assertSame('Lakshmi', $profile->full_name);
        $this->assertSame('9876543210', $profile->phone);
        $this->assertSame(Who::Ladies, $profile->gender);
        $this->assertSame($user->id, $guest->fresh()->customer_id);
        $this->assertNotSame($user->id, $taken->fresh()->customer_id);
    }

    public function test_details_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/account')
            ->post('/account/profile', ['full_name' => '', 'phone' => '123', 'gender' => 'Other'])
            ->assertSessionHasErrors(['full_name', 'gender']);

        $this->actingAs($user)->from('/account')
            ->post('/account/profile', ['full_name' => 'A', 'phone' => '123', 'gender' => 'Gents'])
            ->assertSessionHasErrors(['phone' => 'Enter a valid 10-digit mobile number.']);

        $this->assertNull($user->fresh()->profile);
    }
}
