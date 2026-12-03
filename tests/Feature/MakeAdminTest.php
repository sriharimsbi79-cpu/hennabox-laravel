<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MakeAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_makes_owner_admin(): void
    {
        $this->artisan('hennabox:admin', ['email' => 'Owner@HennaBox.shop', '--name' => 'Srihari'])
            ->expectsQuestion('Password (at least 8 characters)', 'secret-pass-1')
            ->assertSuccessful();

        $user = User::firstWhere('email', 'owner@hennabox.shop');
        $this->assertNotNull($user);
        $this->assertSame('Srihari', $user->name);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->admin->isOwner());
        $this->assertTrue($user->admin->canSee('ramesh-store'));
    }

    public function test_reads_the_password_from_a_file_without_asking(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'hb');
        file_put_contents($file, "file-pass-123\n");

        $this->artisan('hennabox:admin', ['email' => 'owner@hennabox.shop', '--password-file' => $file])
            ->assertSuccessful();

        $user = User::firstWhere('email', 'owner@hennabox.shop');
        $this->assertTrue(Hash::check('file-pass-123', $user->password));
        $this->assertTrue($user->admin->isOwner());

        unlink($file);
    }

    public function test_refuses_a_missing_or_short_password_file(): void
    {
        $this->artisan('hennabox:admin', ['email' => 'owner@hennabox.shop', '--password-file' => '/no/such/file'])
            ->assertFailed();

        $this->assertNull(User::firstWhere('email', 'owner@hennabox.shop'));
    }

    public function test_makes_store_admin_who_sees_only_that_store(): void
    {
        $this->artisan('hennabox:admin', ['email' => 'siva@hennabox.shop', '--store' => 'siva-saloon'])
            ->expectsQuestion('Password (at least 8 characters)', 'secret-pass-2')
            ->assertSuccessful();

        $admin = Admin::firstOrFail();
        $this->assertFalse($admin->isOwner());
        $this->assertSame('Siva Saloon Shop', $admin->store->name);
        $this->assertTrue($admin->canSee('siva-saloon'));
        $this->assertFalse($admin->canSee('ramesh-store'));
        $this->assertFalse($admin->canSee('main'));
    }

    public function test_existing_user_can_keep_password_and_change_role(): void
    {
        $user = User::factory()->create(['email' => 'staff@hennabox.shop', 'password' => 'old-password']);

        $this->artisan('hennabox:admin', ['email' => 'staff@hennabox.shop', '--store' => 'ramesh-store'])
            ->expectsConfirmation('This user exists. Set a new password?', 'no')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->assertSame('ramesh-store', $user->fresh()->admin->store_id);
    }

    public function test_rejects_unknown_store_and_short_password(): void
    {
        $this->artisan('hennabox:admin', ['email' => 'x@hennabox.shop', '--store' => 'no-such-store'])
            ->assertFailed();

        $this->artisan('hennabox:admin', ['email' => 'y@hennabox.shop'])
            ->expectsQuestion('Password (at least 8 characters)', 'short')
            ->assertFailed();

        $this->assertSame(0, Admin::count());
    }
}
