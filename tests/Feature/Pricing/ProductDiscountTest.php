<?php

namespace Tests\Feature\Pricing;

use App\Enums\PurchaseType;
use App\Livewire\Admin\Products\Edit as ProductEdit;
use App\Models\Product;
use App\Models\User;
use App\Services\Pricing\PricingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Product discount: "Price" + optional "Discounted price" → base_price (paid) + compare_at_price (crossed out). */
class ProductDiscountTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->product = Product::where('purchase_type', PurchaseType::Standard)->firstOrFail();
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());
    }

    public function test_admin_discount_is_saved_as_selling_price_with_original_kept(): void
    {
        Livewire::test(ProductEdit::class, ['product' => $this->product])
            ->set('p.base_price', 2000)
            ->set('p.sale_price', '1500')
            ->call('save')
            ->assertHasNoErrors();

        $this->product->refresh();
        $this->assertEquals(1500, (float) $this->product->base_price);
        $this->assertEquals(2000, (float) $this->product->compare_at_price);
        $this->assertTrue($this->product->onSale());

        // Reopening the editor shows the same two fields again.
        Livewire::test(ProductEdit::class, ['product' => $this->product])
            ->assertSet('p.base_price', 2000.0)
            ->assertSet('p.sale_price', '1500');
    }

    public function test_clearing_the_discount_removes_it(): void
    {
        $this->product->update(['base_price' => 1500, 'compare_at_price' => 2000]);

        Livewire::test(ProductEdit::class, ['product' => $this->product])
            ->set('p.sale_price', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->product->refresh();
        $this->assertEquals(2000, (float) $this->product->base_price);
        $this->assertNull($this->product->compare_at_price);
    }

    public function test_discount_must_be_lower_than_the_price(): void
    {
        Livewire::test(ProductEdit::class, ['product' => $this->product])
            ->set('p.base_price', 1000)
            ->set('p.sale_price', '1200')
            ->call('save')
            ->assertHasErrors(['p.sale_price' => 'lt']);
    }

    public function test_storefront_shows_crossed_out_price_and_percent_off(): void
    {
        $this->product->update(['base_price' => 1500, 'compare_at_price' => 2000, 'options' => null]);

        $from = app(PricingService::class)->fromPrice($this->product->fresh());
        $this->assertEquals(1500, $from['amount']);
        $this->assertEquals(2000, $from['was']);
        $this->assertSame(25, $from['off']);

        $this->get(route('product', $this->product))
            ->assertOk()
            ->assertSee('25% off')
            ->assertSee('price-was', false);
    }

    public function test_no_discount_badge_without_a_higher_original_price(): void
    {
        $this->product->update(['compare_at_price' => null]);

        $this->assertFalse($this->product->fresh()->onSale());
        $this->get(route('product', $this->product))->assertOk()->assertDontSee('badge--sale', false);
    }
}
