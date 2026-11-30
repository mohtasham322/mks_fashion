<?php

namespace Tests\Feature;

use App\Enums\CatalogStatus;
use App\Models\Product;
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

    public function test_at_most_eight_products(): void
    {
        Product::query()->update(['featured' => true]);

        $this->assertLessThanOrEqual(8, app(CatalogQuery::class)->bySlugs([])->count());
    }
}
