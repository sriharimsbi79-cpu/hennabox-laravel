<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    protected function owner(): User
    {
        $user = User::factory()->create(['email' => 'owner@hennabox.shop']);
        Admin::create(['user_id' => $user->id, 'store_id' => null]);

        return $user;
    }

    protected function storeAdmin(string $storeId = 'siva-saloon'): User
    {
        $user = User::factory()->create();
        Admin::create(['user_id' => $user->id, 'store_id' => $storeId]);

        return $user;
    }

    /** An order on the built-in catalog. */
    protected function order(array $attrs = []): Order
    {
        return Order::factory()->create($attrs + [
            'shade_id' => 'Dark Brown', 'size_id' => 'Medium', 'grams' => 200, 'store_id' => 'siva-saloon',
        ]);
    }
}
