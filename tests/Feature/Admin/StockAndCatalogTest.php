<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\BoxSize;
use App\Models\Shade;
use App\Models\Stock;
use App\Models\StockMove;
use App\Models\Store;
use App\Models\User;

class StockAndCatalogTest extends AdminTestCase
{
    private function qty(string $loc, string $size): ?int
    {
        return Stock::where('location', $loc)->where('size_id', $size)->value('qty');
    }

    public function test_add_send_and_correct_stock(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/admin/stock/add', ['size' => 'Small', 'qty' => 20, 'note' => 'Bill 42'])
            ->assertSessionHas('status', 'Added 20 Small boxes to main stock.');
        $this->assertSame(20, $this->qty('main', 'Small'));

        $this->actingAs($owner)->post('/admin/stock/send', ['size' => 'Small', 'store' => 'siva-saloon', 'qty' => 25])
            ->assertSessionHas('error', 'Main stock has only 20 Small boxes.');
        $this->assertSame(20, $this->qty('main', 'Small'));

        $this->actingAs($owner)->post('/admin/stock/send', ['size' => 'Small', 'store' => 'siva-saloon', 'qty' => 8])
            ->assertSessionHas('status', 'Sent 8 Small boxes to Siva Saloon Shop.');
        $this->assertSame(12, $this->qty('main', 'Small'));
        $this->assertSame(8, $this->qty('siva-saloon', 'Small'));

        $this->actingAs($owner)->post('/admin/stock/correct', ['location' => 'siva-saloon', 'size' => 'Small', 'qty' => 6, 'low_at' => 3])
            ->assertSessionHas('status', 'Stock updated.');
        $this->assertSame(6, $this->qty('siva-saloon', 'Small'));
        $this->assertSame(3, Stock::where('location', 'siva-saloon')->where('size_id', 'Small')->value('low_at'));
        $this->assertSame(-2, StockMove::latest('id')->first()->qty);

        $this->actingAs($owner)->post('/admin/stock/add', ['size' => 'Small', 'qty' => 0])->assertSessionHas('error', 'Enter how many boxes (1 or more).');
        $this->actingAs($owner)->post('/admin/stock/correct', ['location' => 'main', 'size' => 'Small'])->assertSessionHas('error');

        $this->actingAs($owner)->get('/admin/stock')->assertOk()
            ->assertSee('Added 20 Small boxes to main stock · Bill 42')
            ->assertSee('Sent 8 Small boxes to Siva Saloon Shop')
            ->assertSee('Count corrected at Siva Saloon Shop: −2 Small · counted');
    }

    public function test_store_staff_see_stock_but_cannot_change_it(): void
    {
        Stock::create(['location' => 'ramesh-store', 'size_id' => 'Large', 'qty' => 99]);
        $this->actingAs($this->storeAdmin())->get('/admin/stock')->assertOk()
            ->assertSee('Siva Saloon Shop')->assertDontSee('Ramesh Store')->assertDontSee('Add new boxes')
            ->assertSee('Ask the owner to send more boxes');
    }

    public function test_stores_add_edit_delete(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/admin/stores', ['name' => 'Lakshmi Beauty Parlour', 'address' => 'Main Road', 'town' => 'Chilakaluripet', 'pincode' => '522616', 'active' => '1'])
            ->assertRedirect('/admin/stores')->assertSessionHas('status', 'Lakshmi Beauty Parlour added.');
        $this->assertTrue(Store::find('lakshmi-beauty-parlour')->active);

        $this->actingAs($owner)->post('/admin/stores', ['name' => 'Lakshmi Beauty Parlour', 'address' => 'X', 'town' => 'T', 'pincode' => '522616'])
            ->assertSessionHasErrors(['name' => 'A store with this name already exists.']);
        $this->actingAs($owner)->post('/admin/stores', ['name' => 'New', 'address' => 'Road', 'town' => 'T', 'pincode' => '5226'])
            ->assertSessionHasErrors(['pincode' => 'Pincode must be 6 digits.']);
        $this->actingAs($owner)->post('/admin/stores', ['name' => 'New', 'address' => 'Road', 'town' => 'T', 'pincode' => '522616', 'maps_url' => 'http://x'])
            ->assertSessionHasErrors('maps_url');

        $this->actingAs($owner)->put('/admin/stores/lakshmi-beauty-parlour', ['name' => 'Lakshmi Parlour', 'address' => 'Main Road', 'town' => 'Chilakaluripet', 'pincode' => '522616'])
            ->assertSessionHas('status', 'Lakshmi Parlour saved.');
        $store = Store::find('lakshmi-beauty-parlour');
        $this->assertSame('Lakshmi Parlour', $store->name);
        $this->assertFalse($store->active); // unticked = closed

        // Never used: really deleted.
        $this->actingAs($owner)->delete('/admin/stores/lakshmi-beauty-parlour')->assertSessionHas('status', 'Lakshmi Parlour deleted.');
        $this->assertNull(Store::find('lakshmi-beauty-parlour'));
    }

    public function test_deleting_a_used_store_archives_it_and_removes_its_staff(): void
    {
        $owner = $this->owner();
        $staff = $this->storeAdmin('ramesh-store');
        $order = $this->order(['store_id' => 'ramesh-store']);

        $this->actingAs($owner)->delete('/admin/stores/ramesh-store')->assertSessionHas('status', 'Ramesh Store deleted.');

        $store = Store::find('ramesh-store');
        $this->assertTrue($store->archived);
        $this->assertFalse($store->active);
        $this->assertSame('ramesh-store', $order->fresh()->store_id);
        $this->assertNull(Admin::find($staff->id));
        $this->actingAs($staff)->get('/admin')->assertForbidden();
        $this->get('/')->assertDontSee('Ramesh Store');

        $this->actingAs($owner)->post('/admin/stores', ['name' => 'Ramesh Store', 'address' => 'X Road', 'town' => 'T', 'pincode' => '522616'])
            ->assertSessionHasErrors('name');
    }

    public function test_shades_and_sizes(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/admin/shades', ['id' => '  Copper   Glow ', 'note' => 'Bright', 'hex' => '#B5651D', 'active' => '1'])
            ->assertSessionHas('status', 'Copper Glow added.');
        $this->assertSame('#b5651d', Shade::find('Copper Glow')->hex);
        $this->actingAs($owner)->post('/admin/shades', ['id' => 'copper glow', 'hex' => '#000000'])->assertSessionHas('error', 'This shade already exists.');
        $this->actingAs($owner)->post('/admin/shades', ['id' => 'Pink', 'hex' => 'red'])->assertSessionHasErrors(['hex' => 'Pick a colour.']);

        $this->actingAs($owner)->put('/admin/shades/Maroon', ['note' => 'Wine', 'hex' => '#6e1527'])->assertSessionHas('status', 'Maroon saved.');
        $this->assertFalse(Shade::find('Maroon')->active);
        $this->get('/')->assertDontSee('Maroon')->assertSee('Copper Glow');

        $this->actingAs($owner)->post('/admin/sizes', ['id' => 'Family', 'grams' => 500, 'price' => 799, 'description' => 'Two people', 'active' => '1'])
            ->assertSessionHas('status', 'Family added.');
        $this->actingAs($owner)->put('/admin/sizes/Medium', ['grams' => 200, 'price' => 399, 'active' => '1'])->assertSessionHas('status', 'Medium saved.');
        $this->assertSame(399, BoxSize::find('Medium')->price);
        $this->actingAs($owner)->put('/admin/sizes/Medium', ['grams' => 0, 'price' => 399])->assertSessionHasErrors('grams');
        $this->get('/')->assertSee('₹399')->assertSee('₹799');
    }

    public function test_staff_logins(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/admin/staff', ['name' => 'Siva', 'email' => 'Siva@Example.com', 'password' => 'secret-123', 'store' => 'siva-saloon'])
            ->assertSessionHas('status', 'siva@example.com can now use the admin panel for Siva Saloon Shop.');
        $siva = User::firstWhere('email', 'siva@example.com');
        $this->assertSame('siva-saloon', $siva->admin->store_id);

        $this->actingAs($owner)->post('/admin/staff', ['name' => 'X', 'email' => 'new@example.com', 'store' => 'siva-saloon'])
            ->assertSessionHas('error', 'Set a password for this new login (at least 8 characters).');

        $this->actingAs($owner)->delete('/admin/staff/'.$owner->id)->assertSessionHas('error', 'You cannot remove your own access.');
        $this->actingAs($owner)->delete('/admin/staff/'.$siva->id)->assertSessionHas('status', 'siva@example.com can no longer use the admin panel.');
        $this->assertNull($siva->fresh()->admin);
    }
}
