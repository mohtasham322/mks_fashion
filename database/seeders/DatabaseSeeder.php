<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Reference data (catalog, pricing, print services, settings, content) is always seeded.
     * Demo customers/orders/quotes/artwork and sample staff are seeded outside production only.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            CatalogSeeder::class,
            PricingSeeder::class,
            PrintServicesSeeder::class,
            ContentSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call([
                StaffSeeder::class,
                DemoSeeder::class,
            ]);
        }
    }
}
