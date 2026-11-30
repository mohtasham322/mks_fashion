<div class="search-panel" x-data="searchList">
    <form class="search-panel__form" role="search" action="{{ route('shop') }}">
        <x-icon name="search" />
        <label class="sr-only" for="site-search">Search products</label>
        <input id="site-search" name="q" type="search" placeholder="Search T-shirts, hoodies, DTF…" autocomplete="off"
               aria-controls="search-results" aria-autocomplete="list" x-ref="searchInput"
               wire:model.live.debounce.200ms="q" @keydown="onKey($event)">
        <button type="button" class="btn btn--ghost btn--icon btn--sm" @click="closeSearch()" aria-label="Close search"><x-icon name="x" /></button>
    </form>

    <div id="search-results" class="search-results" role="listbox" aria-label="Search suggestions" x-ref="results">
        @if ($results)
            @if ($results['products']->isEmpty() && $results['categories']->isEmpty())
                <div class="search-suggest">
                    <p class="mb-1"><strong>No matches for “{{ $term }}”.</strong></p>
                    <p class="small muted mb-0">Try “tee”, “hoodie”, “DTF” or browse the <a href="{{ route('shop') }}">full catalogue</a>. For something special, <a href="{{ route('bulk-order') }}">request a quote</a>.</p>
                </div>
            @else
                @foreach ($results['categories'] as $c)
                    <a class="search-result" role="option" href="{{ route('category', $c) }}">
                        <span class="search-result__img" style="display:grid;place-items:center;color:var(--orange-700)"><x-icon :name="$c->icon ?: 'tag'" /></span>
                        <span><span class="search-result__name">{{ $c->name }}</span><br><span class="small muted">Category</span></span>
                    </a>
                @endforeach
                @foreach ($results['products'] as $p)
                    <a class="search-result" role="option" href="{{ route('product', $p) }}">
                        <span class="search-result__img">@if ($ph = $p->mainPhotoUrl())<img src="{{ $ph }}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:contain;background:#fff;border-radius:inherit">@else<x-mockup :spec="\App\Support\Mockup::forProduct($p)" />@endif</span>
                        <span><span class="search-result__name">{{ $p->name }}</span><br><span class="small muted">{{ $p->category?->name }} · from {{ money($p->from['amount'] ?? 0) }}@if (! empty($p->from['off'])) <s class="price-was">{{ money($p->from['was']) }}</s> <span class="price-off">{{ $p->from['off'] }}% off</span>@endif</span></span>
                    </a>
                @endforeach
                <a class="search-result" role="option" href="{{ route('shop', ['q' => $term]) }}">
                    <span class="search-result__img" style="display:grid;place-items:center"><x-icon name="search" /></span>
                    <span class="search-result__name">See all results for “{{ $term }}”</span>
                </a>
            @endif
        @endif
    </div>

    @unless ($results)
        <div class="search-suggest">
            <p class="small muted mb-1">Popular searches</p>
            <div class="chips">
                @foreach ($chips as $c)
                    <a href="{{ route('shop', ['q' => $c]) }}"><span class="chip__box">{{ $c }}</span></a>
                @endforeach
            </div>
        </div>
    @endunless
</div>
