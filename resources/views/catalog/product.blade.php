<x-layouts.app page="shop" :title="$product->name" :description="$product->summary ?: $product->description"
    :image="! empty($product->photos[0]) ? photo_url($product->photos[0]) : null" og-type="product"
    :noindex="$product->status !== \App\Enums\CatalogStatus::Active ? true : null">
    <x-slot:head>
        @php
            $at = '@';
            $availability = match ($product->stock_state ?? 'in_stock') {
                'out_of_stock' => 'OutOfStock',
                'made_to_order', 'quote_only' => 'MadeToOrder',
                'low_stock' => 'LimitedAvailability',
                default => 'InStock',
            };
            $ld = array_filter([
                $at.'context' => 'https://schema.org',
                $at.'type' => 'Product',
                'name' => $product->name,
                'description' => $product->summary ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 300),
                'sku' => $product->slug,
                'brand' => [$at.'type' => 'Brand', 'name' => setting('store.storeName', 'MKS Fashion')],
                'category' => $product->category?->name,
                'image' => collect($product->photos ?? [])->map(fn ($p) => photo_url($p))->values()->all() ?: null,
                'offers' => [
                    $at.'type' => 'Offer',
                    'priceCurrency' => setting('store.currencyCode', 'PKR'),
                    'price' => $product->from['amount'] ?? 0,
                    'availability' => 'https://schema.org/'.$availability,
                    'url' => route('product', $product),
                ],
                'aggregateRating' => ($product->review_count ?? 0) > 0 ? [
                    $at.'type' => 'AggregateRating',
                    'ratingValue' => round((float) $product->review_avg, 1),
                    'reviewCount' => (int) $product->review_count,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ] : null,
            ]);
            $crumbs = array_values(array_filter([
                ['Home', route('home')], ['Shop', route('shop')],
                $product->category ? [$product->category->name, route('category', $product->category)] : null,
                [$product->name, route('product', $product)],
            ]));
            $bc = [
                $at.'context' => 'https://schema.org',
                $at.'type' => 'BreadcrumbList',
                'itemListElement' => array_map(fn ($c, $i) => [$at.'type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]], $crumbs, array_keys($crumbs)),
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        <script type="application/ld+json">{!! json_encode($bc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <div class="container">
        <x-breadcrumbs light :items="array_values(array_filter([
            ['Home', route('home')],
            ['Shop', route('shop')],
            $product->category ? [$product->category->name, route('category', $product->category)] : null,
            [$product->name],
        ]))" />
        <livewire:shop.product-detail :product="$product" />
        <livewire:shop.product-reviews :product-id="$product->id" />
    </div>

    @if ($related->isNotEmpty())
        <section class="section section--cream" aria-labelledby="related-title">
            <div class="container">
                <div class="section-head"><div><p class="eyebrow">You may also like</p><h2 id="related-title">Related products</h2></div></div>
                <div class="product-grid product-grid--4">
                    @foreach ($related as $r)
                        <x-product-card :product="$r" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.app>
