<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Support\RecentOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    private function configureGoogle(): void
    {
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
    }

    private function googleReturns(GoogleUser|RuntimeException $result): void
    {
        $provider = Mockery::mock(Provider::class);
        $result instanceof RuntimeException
            ? $provider->shouldReceive('user')->andThrow($result)
            : $provider->shouldReceive('user')->andReturn($result);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function googleUser(string $id = 'g-123', string $email = 'lakshmi@gmail.com'): GoogleUser
    {
        return (new GoogleUser)->map(['id' => $id, 'name' => 'Lakshmi', 'email' => $email]);
    }

    public function test_sign_in_page(): void
    {
        $this->get('/auth')->assertOk()->assertSee('Continue with Google');
    }

    public function test_not_set_up_yet_shows_a_message(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google')->assertRedirect('/auth')
            ->assertSessionHasErrors(['google' => 'Google sign-in is not set up yet. Please try again later.']);
    }

    public function test_sends_customer_to_google(): void
    {
        $this->configureGoogle();

        $response = $this->get('/auth/google');
        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/', $response->headers->get('Location'));
    }

    public function test_first_sign_in_creates_account_and_adds_this_browsers_orders(): void
    {
        $this->configureGoogle();
        $this->googleReturns($this->googleUser());
        $mine = Order::factory()->create(['ref' => 'HB-AAAAAA', 'phone' => '9876543210']);
        $otherPhone = Order::factory()->create(['ref' => 'HB-BBBBBB', 'phone' => '9000000000']);

        $this->withCookies([RecentOrders::COOKIE => json_encode(['phone' => '9876543210', 'refs' => ['HB-AAAAAA', 'HB-BBBBBB']])])
            ->get('/auth/google/callback')
            ->assertRedirect('/account');

        $user = User::firstWhere('email', 'lakshmi@gmail.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-123', $user->google_id);
        $this->assertNull($user->password);
        $this->assertSame('Lakshmi', $user->profile->full_name);
        $this->assertSame($user->id, $mine->fresh()->customer_id);
        $this->assertNull($otherPhone->fresh()->customer_id);
    }

    public function test_existing_email_is_linked_not_duplicated(): void
    {
        $this->configureGoogle();
        $existing = User::factory()->create(['email' => 'lakshmi@gmail.com', 'name' => 'Lakshmi K']);
        $this->googleReturns($this->googleUser());

        $this->get('/auth/google/callback')->assertRedirect('/account');

        $this->assertSame(1, User::count());
        $this->assertSame('g-123', $existing->fresh()->google_id);
        $this->assertSame('Lakshmi K', $existing->fresh()->name);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_google_error_goes_back_to_sign_in(): void
    {
        $this->configureGoogle();
        $this->googleReturns(new RuntimeException('state mismatch'));

        $this->get('/auth/google/callback')->assertRedirect('/auth')
            ->assertSessionHasErrors(['google' => 'Google sign-in failed. Please try again.']);
        $this->assertGuest();
    }

    public function test_sign_out(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
