<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class StorefrontPreviewSeeder extends Seeder
{
    public function run(): void
    {
        $database = config('database.connections.sqlite.database');
        if (config('database.default') !== 'sqlite' || ! str_starts_with(basename((string) $database), 'storefront-preview-')) {
            throw new RuntimeException('Use the separate storefront preview database.');
        }

        $this->call(LeatherCatalogSeeder::class);
        $this->call(GreenBeltStoreSeeder::class);
    }
}
