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

    public function test_seed_fills_catalog_and_empty_stock(): void
    {
        $this->seed();

        $this->assertSame(6, Shade::count());
        $this->assertSame(3, BoxSize::count());
        $this->assertSame(3, Store::count());
        $this->assertSame(['Small', 'Medium', 'Large'], BoxSize::query()->forWebsite()->pluck('id')->all());
        $this->assertSame(349, BoxSize::find('Medium')->price);
        $this->assertSame('Chilakaluripet', Store::find('siva-saloon')->town);

        // main + 3 stores, 3 sizes each, all at zero
        $this->assertSame(12, Stock::count());
        $this->assertSame(0, (int) Stock::sum('qty'));
        $this->assertSame(3, Stock::where('location', Stock::MAIN)->count());
    }

    public function test_seed_again_keeps_admin_changes(): void
    {
        $this->seed();
        BoxSize::query()->whereKey('Medium')->update(['price' => 399]);
        Stock::query()->where('location', Stock::MAIN)->where('size_id', 'Small')->update(['qty' => 40]);

        $this->seed();

        $this->assertSame(399, BoxSize::find('Medium')->price);
        $this->assertSame(40, Stock::where('location', Stock::MAIN)->where('size_id', 'Small')->value('qty'));
        $this->assertSame(6, Shade::count());
        $this->assertSame(12, Stock::count());
    }
}
