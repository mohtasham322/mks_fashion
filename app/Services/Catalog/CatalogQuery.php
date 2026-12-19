<?php

namespace App\Services\Catalog;

use App\Enums\PurchaseType;
use App\Models\Category;
use App\Models\Product;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Collection;

/**
 * Catalogue listing — port of api.js catalog.products / related / suggest.
 *
 * The catalogue is small (tens of products), so products are loaded once and
 * filtered in memory with exactly the prototype's rules (search haystack, facets
 * counted on the search-filtered set, sort by computed "from" price). If the
 * catalogue grows into the thousands, move search/filters into SQL here.
 */
class CatalogQuery
{
    public const SORTS = [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'name' => 'Name A–Z',
    ];

    public const AVAILABILITY = ['in_stock', 'low_stock', 'made_to_order', 'out_of_stock'];

    public const SIZE_ORDER = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y', '12-13Y'];

    private ?Collection $decorated = null;

    public function __construct(private PricingService $pricing) {}

    /**
     * Every active product, decorated with: from (price), stockStatus, colorCodes.
     *
     * @return Collection<int, Product>
     */
    public function all(): Collection
    {
        if ($this->decorated) {
            return $this->decorated;
        }

        $threshold = (int) setting('store.lowStockThreshold', 5);

        return $this->decorated = Product::query()
            ->active()
            ->with(['category', 'colors', 'inventory'])
            ->withCount('publishedReviews as review_count')
            ->withAvg('publishedReviews as review_avg', 'rating')
            ->get()
            ->each(function (Product $p) use ($threshold) {
                $p->setAttribute('from', $this->pricing->fromPrice($p));
                $p->setAttribute('stock_state', $p->stockStatus(null, $threshold)->value);
            });
    }

    /**
     * @param  array{q?: string, category?: list<string>, type?: string, availability?: list<string>, colors?: list<string>, sizes?: list<string>, min?: string|int|null, max?: string|int|null, sort?: string, featured?: bool}  $q
     * @return array{items: Collection, total: int, facets: array}
     */
    public function search(array $q, ?int $limit = null): array
    {
        $list = $this->all()->filter(fn (Product $p) => self::matches($p, $q['q'] ?? ''));

        // Facets are counted on the search-filtered set (before the other filters)
        $facets = ['categories' => [], 'types' => ['custom' => 0, 'standard' => 0], 'colors' => [], 'sizes' => [], 'availability' => []];
        foreach ($list as $p) {
            $slug = $p->category?->slug ?? '?';
            $facets['categories'][$slug] = ($facets['categories'][$slug] ?? 0) + 1;
            $facets['types'][$p->purchase_type->value]++;
            foreach ($p->colors as $c) {
                $facets['colors'][$c->code] = ($facets['colors'][$c->code] ?? 0) + 1;
            }
            foreach ($p->sizes ?? [] as $s) {
                $facets['sizes'][$s] = ($facets['sizes'][$s] ?? 0) + 1;
            }
            $facets['availability'][$p->stock_state] = ($facets['availability'][$p->stock_state] ?? 0) + 1;
        }
        uksort($facets['sizes'], fn ($a, $b) => self::sizeIndex($a) <=> self::sizeIndex($b));

        $cats = array_values(array_filter($q['category'] ?? []));
        $type = $q['type'] ?? '';
        $avail = array_values(array_filter($q['availability'] ?? []));
        $colors = array_values(array_filter($q['colors'] ?? []));
        $sizes = array_values(array_filter($q['sizes'] ?? []));
        $min = $q['min'] ?? null;
        $max = $q['max'] ?? null;

        $list = $list->filter(function (Product $p) use ($cats, $type, $avail, $colors, $sizes, $min, $max, $q) {
            if ($cats && ! in_array($p->category?->slug, $cats, true)) {
                return false;
            }
            if ($type && $p->purchase_type->value !== $type) {
                return false;
            }
            if ($avail && ! in_array($p->stock_state, $avail, true)) {
                return false;
            }
            if ($colors && ! $p->colors->pluck('code')->intersect($colors)->count()) {
                return false;
            }
            if ($sizes && ! array_intersect($p->sizes ?? [], $sizes)) {
                return false;
            }
            if ($min !== null && $min !== '' && $p->from['amount'] < (float) $min) {
                return false;
            }
            if ($max !== null && $max !== '' && $p->from['amount'] > (float) $max) {
                return false;
            }

            return empty($q['featured']) || $p->featured;
        });

        $list = $this->sort($list, $q['sort'] ?? 'featured');
        $total = $list->count();

        return [
            'items' => $limit ? $list->take($limit)->values() : $list->values(),
            'total' => $total,
            'facets' => $facets,
        ];
    }

    /**
     * Home "Featured" section: products hand-picked in Admin → Homepage content come first (in that order),
     * then every active product with the "Featured" box ticked (newest first) fills the remaining places.
     * Previously the flag was only used when the hand-picked list matched nothing, so newly featured
     * products never appeared while the seeded list still had a valid product.
     */
    public function bySlugs(array $slugs, int $limit = 8): Collection
    {
        $bySlug = $this->all()->keyBy('slug');
        $picked = collect($slugs)->map(fn ($s) => $bySlug->get($s))->filter()->values();

        $flagged = $this->sort($this->all()->where('featured', true), 'featured')
            ->reject(fn (Product $p) => $picked->contains('id', $p->id))
            ->values();

        return $picked->concat($flagged)->take($limit)->values();
    }

    /**
     * Home page product rows shown below "Popular right now". Out-of-stock products are left out.
     *   sale  — discounted products (empty when fewer than 2 are discounted)
     *   new   — newest products, only used when there is no sale row
     *   ready — ready-to-buy products for visitors without artwork
     * Each row prefers products not shown higher up; sale/ready repeat some only to avoid a near-empty row.
     *
     * @param  Collection<int, Product>  $featured  products already shown at the top of the page
     * @return array{sale: Collection, new: Collection, ready: Collection}
     */
    public function homeRows(Collection $featured, int $limit = 8): array
    {
        $shown = $featured->pluck('id')->all();
        $available = $this->sort($this->all(), 'newest')
            ->reject(fn (Product $p) => $p->stock_state === 'out_of_stock')
            ->values();

        $pick = function (Collection $pool) use (&$shown, $limit): Collection {
            [$seen, $fresh] = $pool->partition(fn (Product $p) => in_array($p->id, $shown, true));
            $row = $fresh->count() >= 4 ? $fresh->take($limit) : $fresh->concat($seen)->take(4);
            if ($row->count() < 2) {
                return collect();
            }
            $shown = array_merge($shown, $row->pluck('id')->all());

            return $row->values();
        };

        // When every discounted product is already at the top (with its "% off" badge), a sale row would only repeat it
        $discounted = $available->filter(fn (Product $p) => ! empty($p->from['off']));
        $sale = $discounted->pluck('id')->diff($shown)->isNotEmpty() ? $pick($discounted) : collect();
        $new = $sale->isEmpty()
            ? $pick($available->reject(fn (Product $p) => in_array($p->id, $shown, true)))
            : collect();
        $ready = $pick($available->filter(fn (Product $p) => $p->purchase_type === PurchaseType::Standard));

        return ['sale' => $sale, 'new' => $new, 'ready' => $ready];
    }

    /** Same category scores 2, same purchase type scores 1 (api.catalog.related). */
    public function related(Product $product, int $n = 4): Collection
    {
        return $this->all()
            ->reject(fn (Product $p) => $p->id === $product->id)
            ->sortByDesc(fn (Product $p) => ($p->category_id === $product->category_id ? 2 : 0) + ($p->purchase_type === $product->purchase_type ? 1 : 0))
            ->take($n)
            ->values();
    }

    /** @return array{products: Collection, categories: Collection} */
    public function suggest(string $q): array
    {
        $q = trim($q);

        return [
            'products' => $this->all()->filter(fn (Product $p) => self::matches($p, $q))->take(6)->values(),
            'categories' => $q === '' ? collect() : Category::active()->ordered()->get()
                ->filter(fn (Category $c) => str_contains(mb_strtolower($c->name), mb_strtolower($q)))->values(),
        ];
    }

    /** One decorated product (for the product page). */
    public function decorate(Product $p): Product
    {
        $p->loadMissing(['category', 'colors', 'inventory']);
        $p->loadCount('publishedReviews as review_count');
        $p->loadAvg('publishedReviews as review_avg', 'rating');
        $p->setAttribute('from', $this->pricing->fromPrice($p));
        $p->setAttribute('stock_state', $p->stockStatus(null, (int) setting('store.lowStockThreshold', 5))->value);

        return $p;
    }

    /* ---------------- internals ---------------- */

    private function sort(Collection $list, string $sort): Collection
    {
        return match ($sort) {
            'price-asc' => $list->sortBy(fn ($p) => $p->from['amount']),
            'price-desc' => $list->sortByDesc(fn ($p) => $p->from['amount']),
            'newest' => $list->sortByDesc(fn ($p) => $p->created_at?->getTimestamp()),
            'name' => $list->sortBy(fn ($p) => mb_strtolower($p->name)),
            default => $list->sort(fn ($a, $b) => [(int) $b->featured, $b->created_at?->getTimestamp()] <=> [(int) $a->featured, $a->created_at?->getTimestamp()]),
        };
    }

    /** Every search word must appear in the product's haystack (api.js matches()). */
    public static function matches(Product $p, ?string $q): bool
    {
        $q = trim((string) $q);
        if ($q === '') {
            return true;
        }

        $hay = mb_strtolower(implode(' ', [
            $p->name, $p->summary, $p->description, $p->category?->name,
            implode(' ', $p->badges ?? []),
            $p->colors->pluck('name')->implode(' '),
            $p->purchase_type === PurchaseType::Custom ? 'custom print printing personalised' : 'ready stock design',
        ]));

        foreach (preg_split('/\s+/', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            if (! str_contains($hay, $term)) {
                return false;
            }
        }

        return true;
    }

    private static function sizeIndex(string $s): int
    {
        $i = array_search($s, self::SIZE_ORDER, true);

        return $i === false ? 999 : $i;
    }
}
