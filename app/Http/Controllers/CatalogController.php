<?php

namespace App\Http\Controllers;

use App\Enums\CatalogStatus;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\CatalogQuery;
use App\Services\Pricing\PricingService;
use App\Support\MetaPixel;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function shop(): View
    {
        return view('catalog.shop');
    }

    public function category(Category $category): View
    {
        abort_unless($category->status === CatalogStatus::Active, 404);

        $others = Category::active()->ordered()->withCount(['products' => fn ($q) => $q->active()])->get()
            ->reject(fn (Category $c) => $c->id === $category->id)
            ->sortByDesc(fn (Category $c) => $c->purchase_type === $category->purchase_type)
            ->take(6);

        return view('catalog.category', ['category' => $category, 'related' => $others]);
    }

    public function product(Product $product, CatalogQuery $catalog, PricingService $pricing, MetaPixel $meta): View
    {
        // Drafts stay reachable by direct link (prototype behaviour); archived products 404.
        abort_if($product->status === CatalogStatus::Archived, 404);

        $meta->track('ViewContent', MetaPixel::productData($product, (float) $pricing->fromPrice($product)['amount']));

        return view('catalog.product', [
            'product' => $catalog->decorate($product),
            'related' => $catalog->related($product, 4),
        ]);
    }
}
