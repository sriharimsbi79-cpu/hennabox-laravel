<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * php artisan db:seed — fills the built-in catalog. Safe to run again.
 * Stock starts empty ("not counted yet"), as in the old app: the owner adds
 * or counts boxes on the admin Box stock page.
 * Admins are made with: php artisan hennabox:admin
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogSeeder::class]);
    }
}
