<?php

namespace Tests\Feature;

use App\Models\BoxSize;
use App\Models\Shade;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_fills_catalog(): void
    {
        $this->seed();

        $this->assertSame(6, Shade::count());
        $this->assertSame(3, BoxSize::count());
        $this->assertSame(3, Store::count());
        $this->assertSame(['Small', 'Medium', 'Large'], BoxSize::query()->forWebsite()->pluck('id')->all());
        $this->assertSame(349, BoxSize::find('Medium')->price);
        $this->assertSame('Chilakaluripet', Store::find('siva-saloon')->town);

        // Stock starts "not counted yet", as in the old app.
        $this->assertSame(0, Stock::count());
    }

    public function test_seed_again_keeps_admin_changes(): void
    {
        $this->seed();
        BoxSize::query()->whereKey('Medium')->update(['price' => 399]);
        Stock::create(['location' => Stock::MAIN, 'size_id' => 'Small', 'qty' => 40]);

        $this->seed();

        $this->assertSame(399, BoxSize::find('Medium')->price);
        $this->assertSame(40, Stock::where('location', Stock::MAIN)->where('size_id', 'Small')->value('qty'));
        $this->assertSame(10, Stock::first()->fresh()->low_at);
        $this->assertSame(6, Shade::count());
    }
}
