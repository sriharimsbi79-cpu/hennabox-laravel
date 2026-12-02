<?php

namespace Database\Seeders;

use App\Models\BoxSize;
use App\Models\Shade;
use App\Models\Store;
use Illuminate\Database\Seeder;

/**
 * Built-in shades, box sizes and stores from config/hennabox.php.
 * Safe to run again: it adds missing rows and never changes rows the admin
 * has already edited.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('hennabox.shades') as $i => $s) {
            Shade::query()->firstOrCreate(['id' => $s['id']], [
                'note' => $s['note'], 'hex' => $s['hex'], 'active' => true, 'sort' => $i + 1,
            ]);
        }

        foreach (config('hennabox.sizes') as $i => $s) {
            BoxSize::query()->firstOrCreate(['id' => $s['id']], [
                'description' => $s['desc'], 'grams' => $s['grams'], 'price' => $s['price'], 'active' => true, 'sort' => $i + 1,
            ]);
        }

        foreach (config('hennabox.stores') as $i => $s) {
            Store::query()->firstOrCreate(['id' => $s['slug']], [
                'name' => $s['name'],
                'address' => $s['address'],
                'town' => config('hennabox.town'),
                'pincode' => $s['pincode'],
                'maps_url' => $s['maps_url'],
                'active' => true,
                'archived' => false,
                'sort' => $i + 1,
            ]);
        }
    }
}
