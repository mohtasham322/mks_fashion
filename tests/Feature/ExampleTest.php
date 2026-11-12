<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\PrintServicesSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Smoke test: every storefront page renders with the seeded catalogue. */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_pages_render(): void
    {
        $this->seed([SettingsSeeder::class, CatalogSeeder::class, PricingSeeder::class, PrintServicesSeeder::class, ContentSeeder::class]);

        foreach ([
            '/', '/shop', '/c/custom-t-shirts', '/p/classic-cotton-t-shirt', '/p/never-give-up-tee',
            '/p/dtf-printing-by-the-meter', '/p/staff-polo-shirt', '/about', '/services', '/faq', '/contact',
            '/policies/shipping', '/cart', '/checkout', '/login', '/register', '/admin/login',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/p/does-not-exist')->assertNotFound();
        $this->get('/shop.html')->assertRedirect('/shop');
    }
}
