<div class="catalog" x-data="filtersDrawer">
    @php
        $filterCount = count(array_filter($chips, fn ($c) => $c[0] !== 'q'));
    @endphp

    {{-- Filters: sidebar on desktop, drawer on mobile --}}
    <div class="drawer-backdrop" :class="{ 'is-open': open }" :hidden="!open" @click="close()" hidden></div>
    <aside class="filters" id="filters" aria-label="Filters" :class="{ 'is-open': open }" x-ref="panel">
        <div class="filters__head">
            <h2 class="h4 mb-0">Filters</h2>
            <button type="button" class="icon-btn" @click="close()" aria-label="Close filters"><x-icon name="x" /></button>
        </div>
        <form novalidate @submit.prevent>
            @unless ($fixedCategory)
                <fieldset class="filter-group">
                    <legend><h3>Category</h3></legend>
                    @foreach ($categories as $c)
                        <label class="check">
                            <input type="checkbox" wire:model.live="category" value="{{ $c->slug }}">
                            <span>{{ $c->name }}</span><span class="count">{{ $facets['categories'][$c->slug] ?? 0 }}</span>
                        </label>
                    @endforeach
                </fieldset>
            @endunless

            <fieldset class="filter-group">
                <legend><h3>Order type</h3></legend>
                @foreach (['' => 'All products', 'custom' => 'Custom print ('.$facets['types']['custom'].')', 'standard' => 'Ready to buy ('.$facets['types']['standard'].')'] as $val => $label)
                    <label class="check"><input type="radio" wire:model.live="type" value="{{ $val }}"><span>{{ $label }}</span></label>
                @endforeach
            </fieldset>

            <fieldset class="filter-group">
                <legend><h3>Availability</h3></legend>
                @foreach ($availabilityOptions as $a)
                    <label class="check">
                        <input type="checkbox" wire:model.live="availability" value="{{ $a }}">
                        <span>{{ \App\Enums\StockStatus::from($a)->label() }}</span><span class="count">{{ $facets['availability'][$a] ?? 0 }}</span>
                    </label>
                @endforeach
            </fieldset>

            <fieldset class="filter-group">
                <legend><h3>Starting price ({{ setting('store.currencySymbol', 'Rs') }})</h3></legend>
                <div class="field-row" style="grid-template-columns:1fr 1fr;gap:8px">
                    <div class="field"><label class="label small" for="f-min">Min</label><input class="input input--sm" id="f-min" type="number" min="0" inputmode="numeric" wire:model.live.debounce.500ms="min"></div>
                    <div class="field"><label class="label small" for="f-max">Max</label><input class="input input--sm" id="f-max" type="number" min="0" inputmode="numeric" wire:model.live.debounce.500ms="max"></div>
                </div>
                <p class="help mt-1">Placeholder prices.</p>
            </fieldset>

            @if (! empty($facets['colors']))
                <fieldset class="filter-group">
                    <legend><h3>Colour</h3></legend>
                    <div class="swatches">
                        @foreach (array_keys($facets['colors']) as $code)
                            @php $name = \App\Support\Mockup::colorName($code); @endphp
                            <label class="swatch swatch--sm" title="{{ $name }}">
                                <input type="checkbox" wire:model.live="colors" value="{{ $code }}" aria-label="{{ $name }}">
                                <span class="swatch__chip" style="background:{{ \App\Support\Mockup::hex($code) }}"></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            @if (! empty($facets['sizes']))
                <fieldset class="filter-group">
                    <legend><h3>Size</h3></legend>
                    <div class="chips">
                        @foreach (array_keys($facets['sizes']) as $s)
                            <label class="chip"><input type="checkbox" wire:model.live="sizes" value="{{ $s }}"><span class="chip__box">{{ $s }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            <div class="filter-group"><button type="button" class="link-btn" wire:click="clearFilters">Clear all filters</button></div>
        </form>
        <div class="filters__foot"><button type="button" class="btn btn--dark btn--block" @click="close()">Show results</button></div>
    </aside>

    <div class="catalog__main">
        @unless ($fixedCategory)
            <nav class="cat-tabs" aria-label="Categories">
                <a class="cat-tab" href="{{ route('shop') }}" @if (empty($category)) aria-current="true" @endif>All products</a>
                @foreach ($categories as $c)
                    <a class="cat-tab" href="{{ route('category', $c) }}">{{ $c->name }}</a>
                @endforeach
            </nav>
        @endunless

        <div class="catalog-toolbar">
            <form class="search-inline input-addon" role="search" @submit.prevent>
                <x-icon name="search" />
                <label class="sr-only" for="catalog-q">Search products</label>
                <input class="input" id="catalog-q" type="search" wire:model.live.debounce.400ms="q" placeholder="Search products…">
            </form>
            <div class="catalog-toolbar__right">
                <button type="button" class="btn btn--outline btn--sm filter-btn" @click="show()" aria-controls="filters" :aria-expanded="open.toString()">
                    <x-icon name="sliders" class="icon--sm" />Filters
                    @if ($filterCount)<span class="badge badge--dark">{{ $filterCount }}</span>@endif
                </button>
                <label class="sr-only" for="catalog-sort">Sort by</label>
                <select class="select select--sm" id="catalog-sort" style="width:auto" wire:model.live="sort">
                    @foreach ($sorts as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row row--between mb-2">
            <p class="result-count mb-0" role="status" aria-live="polite">
                {{ $total ? 'Showing '.$items->count().' of '.plural($total, 'product') : 'No products found' }}
            </p>
        </div>

        <div class="active-filters">
            @if ($chips)
                @foreach ($chips as [$key, $value, $label])
                    <button type="button" class="filter-chip" wire:click="removeFilter(@js($key), @js($value))" aria-label="Remove filter {{ $label }}">{{ $label }}<span class="x"><x-icon name="x" /></span></button>
                @endforeach
                <button type="button" class="link-btn small" wire:click="clearFilters">Clear all</button>
            @endif
        </div>

        <div class="product-grid" wire:loading.attr="aria-busy" wire:loading.class="is-loading">
            @forelse ($items as $p)
                <x-product-card :product="$p" wire:key="p-{{ $p->id }}" />
            @empty
                <div style="grid-column:1/-1">
                    <x-empty-state icon="search" title="No products match these filters" text="Try removing a filter or searching for something broader. Need something we don’t list? We can quote custom jobs.">
                        <button type="button" class="btn btn--dark" wire:click="clearFilters">Clear filters</button>
                        <a class="btn btn--outline" href="{{ route('bulk-order') }}">Request a quote</a>
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        @if ($total)
            <div class="load-more">
                <div class="progress" aria-hidden="true"><span style="width:{{ round($items->count() / $total * 100) }}%"></span></div>
                <p class="small muted mb-0">You’ve viewed {{ $items->count() }} of {{ $total }}</p>
                @if ($items->count() < $total)
                    <button type="button" class="btn btn--outline" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore">
                        <span wire:loading.remove wire:target="loadMore">Load more products</span>
                        <span wire:loading wire:target="loadMore"><span class="spinner" aria-hidden="true"></span> Loading…</span>
                    </button>
                @endif
            </div>
        @endif
    </div>
</div>
