<?php

namespace Tests\Feature;

use App\Models\Shade;
use App\Models\Store;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_database_shows_built_in_catalog(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Fresh henna,', false)
            ->assertSee('Natural Brown')
            ->assertSee('₹349')
            ->assertSee('Siva Saloon Shop')
            ->assertSee('wa.me/917993875280', false);
    }

    public function test_home_page_reads_catalog_from_database(): void
    {
        $this->seed(CatalogSeeder::class);
        Shade::query()->whereKey('Maroon')->update(['note' => 'Edited in admin']);
        Shade::query()->whereKey('Burgundy')->update(['active' => false]);
        Store::query()->whereKey('ramesh-store')->update(['archived' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Edited in admin')
            ->assertDontSee('Burgundy')
            ->assertDontSee('Ramesh Store')
            ->assertSee('Siva Saloon Shop');
    }

    public function test_later_pages_show_coming_soon(): void
    {
        foreach (['/order', '/track', '/auth', '/blog'] as $path) {
            $this->get($path)->assertOk()->assertSee('Coming soon');
        }
    }
}
