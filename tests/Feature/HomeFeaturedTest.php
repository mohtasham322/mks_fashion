<?php

namespace Tests\Feature;

use App\Enums\CatalogStatus;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\Catalog\CatalogQuery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Home "Featured": hand-picked products (Homepage content) first, then products with the Featured flag. */
class HomeFeaturedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_flagged_products_are_added_after_the_hand_picked_list(): void
    {
        Product::query()->update(['featured' => false]);
        [$picked, $flaggedA, $flaggedB, $draft] = Product::active()->orderBy('id')->take(4)->get()->all();
        Product::whereIn('id', [$flaggedA->id, $flaggedB->id, $draft->id])->update(['featured' => true]);
        $draft->update(['status' => CatalogStatus::Draft]);

        $slugs = app(CatalogQuery::class)->bySlugs([$picked->slug, 'deleted-product'])->pluck('slug');

        $this->assertSame($picked->slug, $slugs->first(), 'Hand-picked products come first');
        $this->assertTrue($slugs->contains($flaggedA->slug));
        $this->assertTrue($slugs->contains($flaggedB->slug));
        $this->assertFalse($slugs->contains($draft->slug), 'Drafts never show');
        $this->assertCount(3, $slugs);
    }

    public function test_a_product_is_not_listed_twice(): void
    {
        $p = Product::active()->firstOrFail();
        $p->update(['featured' => true]);

        $slugs = app(CatalogQuery::class)->bySlugs([$p->slug])->pluck('slug');

        $this->assertSame(1, $slugs->filter(fn ($s) => $s === $p->slug)->count());
    }

    public function test_products_come_before_the_information_sections(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['Shop by category', 'Popular right now', 'Print your own design', 'Bulk orders and prints only', 'Common questions']);
        $this->get(route('bulk-order'))->assertOk()->assertSee('Quantity discounts');
        $this->get(route('services'))->assertOk()->assertSee('Bold prints. Quality finish.');
    }

    public function test_sample_testimonials_are_hidden_and_real_reviews_show(): void
    {
        $this->get(route('home'))->assertDontSee('Placeholder testimonial')->assertDontSee('What customers say');

        $review = ['product_id' => Product::active()->firstOrFail()->id, 'name' => 'Buyer', 'rating' => 5, 'reviewed_on' => '2026-12-01'];
        ProductReview::create($review + ['body' => 'Lovely soft fabric', 'published' => true]);
        ProductReview::create($review + ['body' => 'Not approved yet', 'published' => false]);

        $this->get(route('home'))->assertSee('What customers say')->assertSee('Lovely soft fabric')->assertDontSee('Not approved yet');
    }

    public function test_sale_row_replaces_new_arrivals_when_products_are_discounted(): void
    {
        Product::query()->update(['compare_at_price' => null]);
        $rows = app(CatalogQuery::class)->homeRows(collect());
        $this->assertTrue($rows['sale']->isEmpty());
        $this->assertTrue($rows['new']->isNotEmpty());

        $sale = Product::active()->where('purchase_type', 'standard')->take(2)->get();
        $sale->each(fn (Product $p) => $p->update(['compare_at_price' => $p->base_price * 2]));

        $rows = app(CatalogQuery::class)->homeRows(collect());
        $this->assertEqualsCanonicalizing($sale->pluck('id')->all(), $rows['sale']->pluck('id')->all());
        $this->assertTrue($rows['new']->isEmpty());

        // Discounted products already at the top of the page are not repeated in a sale row
        $this->assertTrue(app(CatalogQuery::class)->homeRows($sale)['sale']->isEmpty());
    }

    public function test_at_most_eight_products(): void
    {
        Product::query()->update(['featured' => true]);

        $this->assertLessThanOrEqual(8, app(CatalogQuery::class)->bySlugs([])->count());
    }
}
