<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * php artisan db:seed — fills the built-in catalog and empty stock rows.
 * Safe to run again. Admins are made with: php artisan hennabox:admin
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogSeeder::class, StockSeeder::class]);
    }
}
