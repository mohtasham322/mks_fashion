<x-layouts.app page="shop" :title="$category->name" :description="$category->summary">
    <section class="page-hero">
        <div class="container page-hero__inner cat-hero">
            <div>
                <x-breadcrumbs :items="[['Home', route('home')], ['Shop', route('shop')], [$category->name]]" />
                <h1>{{ $category->name }}</h1>
                <p>{{ $category->intro ?: $category->summary }}</p>
                <div class="row mt-3">
                    @if ($category->purchase_type->value === 'custom')
                        <a class="btn btn--primary" href="{{ route('customize') }}">Start a custom design</a>
                        <a class="btn btn--outline-light" href="{{ route('bulk-order') }}">Request a bulk quote</a>
                    @else
                        <a class="btn btn--primary" href="#catalog">Browse designs</a>
                        <a class="btn btn--outline-light" href="{{ route('customize') }}">Or print your own</a>
                    @endif
                </div>
            </div>
            <div class="cat-hero__art" aria-hidden="true"><x-mockup :spec="\App\Support\Mockup::forCategory($category)" /></div>
        </div>
    </section>

    <div class="container" id="catalog">
        <livewire:shop.catalog :fixed-category="$category->slug" />
    </div>

    <section class="section section--cream" aria-labelledby="related-title">
        <div class="container">
            <div class="section-head"><div><p class="eyebrow">Keep exploring</p><h2 id="related-title">Related categories</h2></div></div>
            <div class="grid-3">
                @foreach ($related as $c)
                    <a class="category-tile" href="{{ route('category', $c) }}">
                        <span class="category-tile__img"><x-mockup :spec="\App\Support\Mockup::forCategory($c)" /></span>
                        <span><strong>{{ $c->name }}</strong><span>{{ $c->summary }}</span><br><span class="small">{{ plural($c->products_count, 'product') }}</span></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.app>
