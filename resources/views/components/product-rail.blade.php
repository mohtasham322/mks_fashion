{{-- One row of product cards: swipe on touch screens, arrow buttons on desktop (Alpine "rail" in app.js).
     Expects products decorated by CatalogQuery. Renders nothing when there are no products. --}}
@props(['id', 'title', 'products', 'href', 'linkText' => 'View all', 'cream' => false])
@if ($products->isNotEmpty())
    <section class="section section--compact @if ($cream) section--cream @endif" aria-labelledby="{{ $id }}" x-data="rail">
        <div class="container">
            <div class="section-head section-head--row">
                <h2 id="{{ $id }}">{{ $title }}</h2>
                <div class="rail-nav">
                    <a class="arrow-link" href="{{ $href }}">{{ $linkText }} <x-icon name="arrow-right" class="icon--sm" /></a>
                    <span class="rail-nav__btns" x-show="scrollable" x-cloak>
                        <button type="button" class="rail-btn" @click="move(-1)" :disabled="atStart" aria-label="Previous products: {{ $title }}"><x-icon name="chevron-left" /></button>
                        <button type="button" class="rail-btn" @click="move(1)" :disabled="atEnd" aria-label="Next products: {{ $title }}"><x-icon name="chevron-right" /></button>
                    </span>
                </div>
            </div>
            <div class="rail rail--products" x-ref="track" @scroll.passive="update()" @resize.window="update()">
                @foreach ($products as $p)
                    <x-product-card :product="$p" />
                @endforeach
            </div>
        </div>
    </section>
@endif
