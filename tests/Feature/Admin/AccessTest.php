<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

class AccessTest extends AdminTestCase
{
    public function test_guests_go_to_admin_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/orders')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Store admin');
    }

    public function test_sign_in_and_out(): void
    {
        $owner = $this->owner();

        $this->post('/admin/login', ['email' => 'OWNER@hennabox.shop', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Wrong email or password.']);
        $this->assertGuest();

        $this->post('/admin/login', ['email' => 'owner@hennabox.shop', 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_too_many_wrong_passwords_are_blocked(): void
    {
        $this->owner();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'owner@hennabox.shop', 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => 'owner@hennabox.shop', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Too many tries. Please wait a few minutes and try again.']);
        $this->assertGuest();
    }

    public function test_signed_in_but_not_admin_waits_for_access(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'cust@example.com']))
            ->get('/admin')->assertForbidden()->assertSee('Waiting for access')->assertSee('cust@example.com');
    }

    public function test_store_staff_cannot_use_owner_pages(): void
    {
        $staff = $this->storeAdmin();

        $this->actingAs($staff)->get('/admin')->assertOk()->assertSee('Store staff')->assertDontSee('/admin/staff');
        foreach (['/admin/stores', '/admin/shades', '/admin/sizes', '/admin/staff'] as $page) {
            $this->actingAs($staff)->get($page)->assertForbidden()->assertSee('Only the owner can manage this page.');
        }
        $this->actingAs($staff)->post('/admin/stock/add', ['size' => 'Small', 'qty' => 5])->assertForbidden();
        $this->actingAs($staff)->post('/admin/shades', ['id' => 'Blue', 'hex' => '#0000ff'])->assertForbidden();
    }

    public function test_owner_sees_every_page(): void
    {
        $owner = $this->owner();
        foreach (['/admin', '/admin/orders', '/admin/soak', '/admin/payments', '/admin/stock', '/admin/stores', '/admin/shades', '/admin/sizes', '/admin/staff'] as $page) {
            $this->actingAs($owner)->get($page)->assertOk();
        }
    }

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $owner = $this->owner();

        $this->post('/admin/forgot-password', ['email' => 'owner@hennabox.shop'])->assertSessionHas('status');
        $this->post('/admin/forgot-password', ['email' => 'nobody@hennabox.shop'])->assertSessionHas('status'); // same answer

        $token = null;
        Notification::assertSentTo($owner, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get('/admin/reset-password/'.$token.'?email=owner@hennabox.shop')->assertOk()->assertSee('Set a new password');
        $this->post('/admin/reset-password', [
            'token' => $token, 'email' => 'owner@hennabox.shop', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertRedirect('/admin/login');

        $this->post('/admin/login', ['email' => 'owner@hennabox.shop', 'password' => 'new-password-1'])->assertRedirect('/admin');
    }
}
