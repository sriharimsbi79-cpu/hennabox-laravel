<?php

namespace Database\Seeders;

use App\Models\BoxSize;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Database\Seeder;

/**
 * An empty stock row (0 boxes) for every size at main stock and at every
 * store, so the stock page shows the full grid. Never changes existing counts.
 */
class StockSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [Stock::MAIN, ...Store::query()->where('archived', false)->pluck('id')];

        foreach ($locations as $location) {
            foreach (BoxSize::query()->pluck('id') as $size) {
                Stock::query()->firstOrCreate(['location' => $location, 'size_id' => $size], ['qty' => 0, 'low_at' => 0]);
            }
        }
    }
}
