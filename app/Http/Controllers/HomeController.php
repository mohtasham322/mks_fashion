<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Testimonial;
use App\Services\Catalog\CatalogQuery;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Studio photos for the hero carousel (filename => [alt, width, height]). */
    private const SLIDES = [
        'studio-rack-tees.jpg' => ['Custom printed T-shirts on hangers in the MKS Fashion studio: black, white, cream and orange tees with bold graphic prints', 1092, 525],
        'dtf-heat-press.jpg' => ['A heat press applying a colourful DTF mountain design onto a black T-shirt', 1092, 610],
        'dtf-printer-studio.jpg' => ['A DTF printer producing film transfers next to a finished black T-shirt', 1000, 911],
        'ready-design-tees.jpg' => ['Folded round-neck T-shirts in several colours with printed designs', 900, 480],
    ];

    private const MAX_REVIEWS = 6;

    public function __invoke(CatalogQuery $catalog, PricingService $pricing): View
    {
        $home = setting('home', []);
        $hero = $home['hero'] ?? [];

        // The image chosen in Admin → Homepage content is shown first
        $slides = self::SLIDES;
        if (! empty($hero['image']) && isset($slides[$hero['image']])) {
            $slides = [$hero['image'] => $slides[$hero['image']]] + $slides;
        }

        $featured = $catalog->bySlugs($home['featuredProducts'] ?? []);
        $tiers = $pricing->rules()['tierSets']['apparel']['tiers'] ?? [];

        return view('pages.home', [
            'hero' => $hero,
            'slides' => $slides,
            'categories' => $this->categories($catalog),
            'featured' => $featured,
            'rows' => $catalog->homeRows($featured),
            'maxDiscount' => (float) collect($tiers)->max('discountPct'),
            'reviews' => $this->reviews(),
            'faqs' => Faq::active()->where('show_on_home', true)->take(4)->get(),
        ]);
    }

    /**
     * Visible categories that have products, in the admin order. The tile shows the first real
     * product photo in the category, or the category's own mockup when there is none.
     *
     * @return Collection<int, array{category: Category, photo: ?string}>
     */
    private function categories(CatalogQuery $catalog): Collection
    {
        $byCategory = $catalog->all()->groupBy('category_id');

        return Category::active()->ordered()->get()->toBase()
            ->filter(fn (Category $c) => $byCategory->has($c->id))
            ->map(fn (Category $c) => [
                'category' => $c,
                'photo' => $byCategory[$c->id]->toBase()->map(fn (Product $p) => $p->mainPhotoUrl())->filter()->first(),
            ])
            ->values();
    }

    /**
     * Testimonials (Admin → Homepage content) first, then the latest published 4–5 star product reviews.
     * The seeded "Placeholder testimonial" records are never shown to customers.
     *
     * @return Collection<int, array{name: string, note: ?string, rating: int, body: string, verified: bool, product: ?Product}>
     */
    private function reviews(): Collection
    {
        $testimonials = Testimonial::active()->get()->toBase()
            ->reject(fn (Testimonial $t) => Str::startsWith(trim($t->body), 'Placeholder testimonial'))
            ->map(fn (Testimonial $t) => [
                'name' => $t->name, 'note' => $t->role, 'rating' => $t->rating, 'body' => $t->body,
                'verified' => false, 'product' => null,
            ]);

        $reviews = ProductReview::published()
            ->where('rating', '>=', 4)
            ->whereHas('product', fn ($q) => $q->active())
            ->with('product')
            ->orderByDesc('reviewed_on')->orderByDesc('id')
            ->take(self::MAX_REVIEWS)
            ->get()->toBase()
            ->map(fn (ProductReview $r) => [
                'name' => $r->name, 'note' => null, 'rating' => $r->rating, 'body' => $r->body,
                'verified' => $r->verified, 'product' => $r->product,
            ]);

        return $testimonials->concat($reviews)->take(self::MAX_REVIEWS)->values();
    }
}
