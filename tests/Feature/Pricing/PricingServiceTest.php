<?php

namespace Tests\Feature\Pricing;

use App\Models\Product;
use App\Services\Pricing\PricingService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\PrintServicesSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The PHP pricing port must give the same numbers as the prototype's pricing-engine.js /
 * print-pricing.js. Several expectations come straight from the prototype's sample orders.
 */
class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, CatalogSeeder::class, PricingSeeder::class, PrintServicesSeeder::class]);
        $this->pricing = new PricingService;
    }

    private function product(string $slug): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    public function test_custom_tee_with_two_dtf_locations_and_small_bulk_tier(): void
    {
        $est = $this->pricing->estimate($this->product('classic-cotton-t-shirt'), [
            'color' => 'orange', 'options' => ['fabric' => 'regular'],
            'sizes' => ['S' => 2, 'M' => 4, 'L' => 4, 'XL' => 2],
            'areas' => ['front', 'back'], 'method' => 'dtf',
        ]);

        $this->assertTrue($est['valid']);
        $this->assertSame(12, $est['qty']);
        $this->assertEquals(22200, $est['gross']);        // 12 × (950 garment + 450 + 450 print)
        $this->assertEquals(1776, $est['tierDiscount']);  // 8% "Small bulk" from 12 pcs
        $this->assertEquals(20424, $est['total']);
        $this->assertTrue($est['requiresArtworkApproval']);
    }

    public function test_size_surcharge_and_option_delta(): void
    {
        $est = $this->pricing->estimate($this->product('classic-cotton-t-shirt'), [
            'color' => 'white', 'options' => ['fabric' => 'heavy'],
            'sizes' => ['2XL' => 1], 'areas' => ['front'], 'method' => 'dtf',
        ]);

        // 950 + 180 heavy fabric + 100 2XL surcharge + 450 front DTF
        $this->assertEquals(1680, $est['total']);
    }

    public function test_screen_printing_minimum_and_setup_fee(): void
    {
        $tee = $this->product('classic-cotton-t-shirt');
        $small = $this->pricing->estimate($tee, ['color' => 'white', 'sizes' => ['M' => 10], 'areas' => ['front'], 'method' => 'screen']);
        $this->assertFalse($small['valid']);
        $this->assertStringContainsString('at least 24', $small['errors'][0]);

        $ok = $this->pricing->estimate($tee, ['color' => 'white', 'sizes' => ['M' => 24], 'areas' => ['front', 'back'], 'method' => 'screen']);
        $this->assertTrue($ok['valid']);
        $this->assertEquals(5000, $ok['setupFees']); // 2,500 per location
    }

    public function test_orders_above_instant_limit_need_a_quote(): void
    {
        $est = $this->pricing->estimate($this->product('never-give-up-tee'), ['color' => 'black', 'sizes' => ['M' => 251]]);
        $this->assertTrue($est['requiresQuote']);
    }

    public function test_transfer_priced_by_size_band_with_quantity_tier(): void
    {
        $p = $this->product('dtf-transfers-by-quantity');

        // Prototype order MKS-1047 line 1: 150 × 8×8 cm → Logo band Rs 60, 18% bulk → Rs 7,380
        $a = $this->pricing->estimate($p, ['material' => 'dtf-film', 'design' => ['name' => 'Chest', 'width' => 8, 'height' => 8, 'unit' => 'cm'], 'qty' => 150]);
        $this->assertEquals(9000, $a['gross']);
        $this->assertEquals(1620, $a['tierDiscount']);
        $this->assertEquals(7380, $a['total']);
        $this->assertEquals(49.2, $a['unitAvg']);

        // Line 2: 60 × 25×30 cm → A3 band Rs 480, 10% batch → Rs 25,920
        $b = $this->pricing->estimate($p, ['material' => 'dtf-film', 'design' => ['name' => 'Back', 'width' => 25, 'height' => 30, 'unit' => 'cm'], 'qty' => 60]);
        $this->assertSame('b4', $b['band']['id']);
        $this->assertEquals(25920, $b['total']);
    }

    public function test_band_lookup_allows_rotation_and_inches(): void
    {
        $p = $this->product('dtf-transfers-by-quantity');
        // 29.7 × 21 (landscape A4) still fits the A4 band
        $rot = $this->pricing->estimate($p, ['material' => 'dtf-film', 'design' => ['width' => 29.7, 'height' => 21, 'unit' => 'cm'], 'qty' => 1]);
        $this->assertSame('b3', $rot['band']['id']);
        // 3 × 3 in = 7.62 cm → Logo band
        $in = $this->pricing->estimate($p, ['material' => 'dtf-film', 'design' => ['width' => 3, 'height' => 3, 'unit' => 'in'], 'qty' => 1]);
        $this->assertSame('b1', $in['band']['id']);
    }

    public function test_adhesive_material_multiplier(): void
    {
        $est = $this->pricing->estimate($this->product('dtf-transfers-by-quantity'), [
            'material' => 'uv-dtf', 'design' => ['width' => 8, 'height' => 8, 'unit' => 'cm'], 'qty' => 1,
        ]);
        $this->assertEquals(81, $est['total']); // round(60 × 1.35)
    }

    public function test_oversize_transfer_goes_to_layout_review(): void
    {
        $est = $this->pricing->estimate($this->product('dtf-transfers-by-quantity'), [
            'material' => 'dtf-film', 'design' => ['width' => 50, 'height' => 60, 'unit' => 'cm'], 'qty' => 10,
        ]);
        $this->assertTrue($est['valid']);
        $this->assertTrue($est['layoutReview']);
        $this->assertTrue($est['requiresQuote']);
        $this->assertFalse($est['priced']);
    }

    public function test_printing_by_the_linear_metre(): void
    {
        $p = $this->product('dtf-printing-by-the-meter');

        // Prototype order MKS-1042: 2.5 linear m on the 58 cm roll → Rs 4,500
        $gang = $this->pricing->estimate($p, ['material' => 'dtf-film', 'rollWidth' => 'rw58', 'length' => 2.5, 'artworkMode' => 'gang']);
        $this->assertTrue($gang['valid']);
        $this->assertSame('m', $gang['unit']);
        $this->assertEquals(4500, $gang['total']);
        $this->assertFalse($gang['requiresQuote']);

        $tiered = $this->pricing->estimate($p, ['material' => 'dtf-film', 'rollWidth' => 'rw58', 'length' => 10, 'artworkMode' => 'gang']);
        $this->assertEquals(18000 - 2160, $tiered['total']); // 12% from 10 m
    }

    public function test_length_rules(): void
    {
        $p = $this->product('dtf-printing-by-the-meter');
        $base = ['material' => 'dtf-film', 'rollWidth' => 'rw58', 'artworkMode' => 'gang'];

        $this->assertStringContainsString('Minimum length', $this->pricing->estimate($p, $base + ['length' => 0.3])['errors'][0]);
        $this->assertStringContainsString('steps of 0.1', $this->pricing->estimate($p, $base + ['length' => 1.25])['errors'][0]);
    }

    public function test_individual_designs_and_arrangement_need_layout_review(): void
    {
        $p = $this->product('dtf-printing-by-the-meter');
        $est = $this->pricing->estimate($p, [
            'material' => 'dtf-film', 'rollWidth' => 'rw58', 'length' => 0, 'artworkMode' => 'individual', 'arrangement' => true,
            'designs' => [['name' => 'A', 'width' => 9, 'height' => 9, 'unit' => 'cm', 'repeat' => 40], ['name' => 'B', 'width' => 25, 'height' => 12, 'unit' => 'cm', 'repeat' => 12]],
        ]);
        $this->assertTrue($est['valid']);
        $this->assertTrue($est['layoutReview']);
        $this->assertTrue($est['requiresQuote']);
        $this->assertFalse($est['priced']);
        $this->assertEquals(500 + 2 * 50, $est['setupFees']);
    }

    public function test_from_prices(): void
    {
        $this->assertEquals(950, $this->pricing->fromPrice($this->product('classic-cotton-t-shirt'))['amount']);
        $this->assertEquals(60, $this->pricing->fromPrice($this->product('dtf-transfers-by-quantity'))['amount']);
        $this->assertEquals(1100, $this->pricing->fromPrice($this->product('dtf-printing-by-the-meter'))['amount']);
    }
}
