@php $p = $product; $limits = $p->limits ?? []; @endphp
<div>
    <div class="pdp">
        {{-- Gallery: re-keyed on colour so Alpine restarts at the first image --}}
        <div class="gallery" wire:key="gallery-{{ $color }}" x-data="gallery({{ count($gallery) }})">
            <div class="gallery__main" tabindex="0" aria-roledescription="carousel" @keydown.arrow-right.prevent="next()" @keydown.arrow-left.prevent="prev()"
                 :aria-label="'Product images, ' + (view + 1) + ' of {{ count($gallery) }}. Use arrow keys to browse.'">
                @foreach ($gallery as $i => $g)
                    <div :hidden="view !== {{ $i }}" @if ($i) hidden @endif style="display:contents">
                        @if ($g['type'] === 'mock')
                            {!! $g['svg'] !!}
                        @else
                            <img src="{{ $g['src'] }}" alt="{{ $p->name }} — {{ $g['caption'] }}" @if ($i) loading="lazy" @endif>
                        @endif
                        <span class="gallery__caption">{{ $g['caption'] }}</span>
                    </div>
                @endforeach
                @if (count($gallery) > 1)
                    <button type="button" class="btn btn--icon btn--sm gallery__nav gallery__nav--prev" @click="prev()" aria-label="Previous image"><x-icon name="chevron-left" /></button>
                    <button type="button" class="btn btn--icon btn--sm gallery__nav gallery__nav--next" @click="next()" aria-label="Next image"><x-icon name="chevron-right" /></button>
                @endif
            </div>
            @if (count($gallery) > 1)
                <div class="gallery__thumbs" role="tablist" aria-label="Choose image">
                    @foreach ($gallery as $i => $g)
                        <button type="button" class="gallery__thumb" role="tab" @click="view = {{ $i }}" :aria-selected="(view === {{ $i }}).toString()" aria-label="Image {{ $i + 1 }}: {{ $g['caption'] }}">
                            @if ($g['type'] === 'mock') {!! $g['svg'] !!} @else <img src="{{ $g['src'] }}" alt="" loading="lazy"> @endif
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <div class="row" style="gap:8px">
                <x-type-badge :type="$p->purchase_type" />
                <x-stock-badge :status="$stockBadge" />
                @foreach ($p->badges ?? [] as $b)<span class="badge badge--dark">{{ $b }}</span>@endforeach
            </div>
            <h1 class="pdp__title">{{ $p->name }}</h1>
            <a class="pdp__rating" href="#reviews">
                @if ($reviewCount)
                    <x-rating-stars :value="$reviewAvg" />
                    <span><strong>{{ number_format($reviewAvg, 1) }}</strong> · {{ $reviewCount }} {{ $reviewCount === 1 ? 'review' : 'reviews' }}</span>
                @else
                    <x-rating-stars :value="0" />
                    <span>No reviews yet — be the first</span>
                @endif
            </a>
            <p class="muted">{{ $p->summary }}</p>
            <div class="pdp__price" aria-live="polite">
                <strong>{{ $priceMain }}@if ($priceSuffix) <small class="small muted" style="font-size:1rem">{{ $priceSuffix }}</small>@endif</strong>
                @if ($priceOff)
                    <s class="price-was price-was--lg"><span class="sr-only">Original price </span>{{ $priceWas }}</s>
                    <span class="badge badge--sale">{{ $priceOff }}% off</span>
                @endif
                <span class="small muted">{{ $priceNote }}</span>
            </div>

            {{-- Colour --}}
            @if ($garment && $p->colors->isNotEmpty())
                <div class="pdp__section">
                    <div class="pdp__label"><span id="lbl-color">Colour</span><span>{{ \App\Support\Mockup::colorName($color) }}</span></div>
                    <div class="swatches" role="radiogroup" aria-labelledby="lbl-color">
                        @foreach ($p->colors as $c)
                            <label class="swatch" title="{{ $c->name }}">
                                <input type="radio" name="color" value="{{ $c->code }}" wire:model.live="color" aria-label="{{ $c->name }}">
                                <span class="swatch__chip" style="background:{{ $c->hex }}"></span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Options --}}
            @foreach ($p->options ?? [] as $o)
                <div class="pdp__section">
                    <div class="pdp__label" id="lbl-{{ $o['id'] }}">{{ $o['label'] }}</div>
                    <div class="chips" role="radiogroup" aria-labelledby="lbl-{{ $o['id'] }}">
                        @foreach ($o['values'] as $v)
                            <label class="chip">
                                <input type="radio" name="opt-{{ $o['id'] }}" value="{{ $v['id'] }}" wire:model.live="options.{{ $o['id'] }}">
                                <span class="chip__box">{{ $v['label'] }}@if (! empty($v['priceDelta']))<small>+{{ money($v['priceDelta']) }}</small>@endif</span>
                            </label>
                        @endforeach
                    </div>
                    @if (! $garment && $loop->first && $stockLine)
                        <p class="stock-line mt-1 {{ $stockLine['class'] }}">@if ($stockLine['icon'])<x-icon :name="$stockLine['icon']" class="icon--sm" />@endif{{ $stockLine['text'] }}</p>
                    @endif
                </div>
            @endforeach

            {{-- Sizes --}}
            @if ($garment && ! empty($p->sizes))
                <div class="pdp__section @error('size') is-invalid @enderror">
                    <div class="pdp__label">
                        <span id="lbl-size">Size</span>
                        @if ($custom)<span>Mix sizes in the builder</span>@else<a href="#specs" class="small">Size &amp; fit notes</a>@endif
                    </div>
                    @if ($custom)
                        <div class="chips">
                            @foreach ($p->sizes as $s)
                                <span class="chip__box" style="cursor:default">{{ $s }}@if (! empty($surcharges[$s]))<small>+{{ money($surcharges[$s]) }}</small>@endif</span>
                            @endforeach
                        </div>
                    @else
                        <div class="chips" role="radiogroup" aria-labelledby="lbl-size">
                            @foreach ($p->sizes as $s)
                                @php $out = ($sizeStock[$s] ?? null) === 0; @endphp
                                <label class="chip">
                                    <input type="radio" name="size" value="{{ $s }}" wire:model.live="size" @disabled($out) aria-label="{{ $s }}{{ $out ? ' — out of stock' : '' }}">
                                    <span class="chip__box">{{ $s }}@if (! empty($surcharges[$s]))<small>+{{ money($surcharges[$s]) }}</small>@endif</span>
                                </label>
                            @endforeach
                        </div>
                        @if ($stockLine)
                            <p class="stock-line mt-1 {{ $stockLine['class'] }}" aria-live="polite">@if ($stockLine['icon'])<x-icon :name="$stockLine['icon']" class="icon--sm" />@endif{{ $stockLine['text'] }}</p>
                        @endif
                    @endif
                    @error('size')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif

            {{-- Buy area --}}
            <div x-data="stickyBuy" x-init="$nextTick(() => watch($refs.buyTarget))">
                @if ($printMode)
                    <div class="pdp__section">
                        <div class="alert alert--info mb-2"><x-icon name="layers" /><div><strong>Prints only — no garment.</strong>
                            @if ($printMode === 'meter')
                                Ordered in <strong>linear metres</strong> (metres of roll length at the roll width you choose — not square metres). Upload a gang sheet, or individual designs for a layout review.
                            @else
                                Ordered in <strong>pieces</strong>. Upload each design, enter its print width × height and how many you need; each design is priced by size band with quantity discounts.
                            @endif
                        </div></div>
                        <div class="pdp__buy" x-ref="buyTarget"><a class="btn btn--primary btn--lg" href="{{ $customizeHref }}"><x-icon :name="$printMode === 'meter' ? 'ruler' : 'layers'" />{{ $printMode === 'meter' ? 'Order by the metre' : 'Order prints' }}</a></div>
                        <p class="help mt-2">You can also request a quote from the builder.</p>
                    </div>
                @elseif ($custom)
                    <div class="pdp__section">
                        <div class="alert alert--info mb-2"><x-icon name="palette" /><div><strong>This is a custom-print product.</strong> Choose print locations, upload your artwork and mix sizes in the design builder. You’ll see an indicative price before adding to cart; the team sends a proof before printing.</div></div>
                        <div class="pdp__buy" x-ref="buyTarget">
                            <a class="btn btn--primary btn--lg" href="{{ $customizeHref }}"><x-icon name="palette" />Customise this product</a>
                            <a class="btn btn--outline btn--lg" href="{{ route('bulk-order', ['product' => $p->slug]) }}">Request bulk quote</a>
                        </div>
                        <p class="help mt-2">{{ ($limits['min'] ?? 1) > 1 ? 'Minimum '.$limits['min'].' pieces. ' : 'Order from 1 piece. ' }}Bulk pricing from {{ $limits['bulkFrom'] ?? '—' }}+ pieces.</p>
                    </div>
                @else
                    <div class="pdp__section">
                        <div class="pdp__label"><label for="pdp-qty">Quantity</label><span>Bulk pricing from {{ $limits['bulkFrom'] ?? '—' }}+</span></div>
                        <form class="pdp__buy" wire:submit="addToCart" novalidate x-ref="buyTarget">
                            <div class="qty">
                                <button type="button" wire:click="step(-1)" aria-label="Decrease quantity"><x-icon name="minus" class="icon--sm" /></button>
                                <input type="number" inputmode="numeric" id="pdp-qty" wire:model.live.debounce.300ms="qty" min="1" max="{{ $maxQty }}" aria-label="Quantity">
                                <button type="button" wire:click="step(1)" aria-label="Increase quantity"><x-icon name="plus" class="icon--sm" /></button>
                            </div>
                            <button type="submit" class="btn btn--primary btn--lg" @disabled($stockLine['out'] ?? false) wire:loading.attr="disabled" wire:target="addToCart">
                                <x-icon name="cart" />Add to cart
                            </button>
                        </form>
                        <p class="help mt-2"><a href="{{ route('bulk-order', ['product' => $p->slug]) }}">Need a large quantity? Request a bulk quote →</a></p>
                    </div>
                @endif

                {{-- Sticky mobile bar once the main buy area scrolls away --}}
                <div class="sticky-buy" :class="{ 'is-visible': visible }" :aria-hidden="(!visible).toString()" aria-hidden="true">
                    <div class="sticky-buy__price"><small>{{ $p->name }}</small><span>{{ $priceMain }}</span></div>
                    @if ($custom)
                        <a class="btn btn--primary" href="{{ $customizeHref }}" :tabindex="visible ? 0 : -1" tabindex="-1">{{ $printMode ? 'Order prints' : 'Customise' }}</a>
                    @else
                        <button type="button" class="btn btn--primary" wire:click="addToCart" :tabindex="visible ? 0 : -1" tabindex="-1">Add to cart</button>
                    @endif
                </div>
            </div>

            {{-- Bulk pricing --}}
            <div class="pdp__section">
                <h2 class="h4">Bulk pricing</h2>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <caption class="sr-only">Price per piece by quantity</caption>
                        <thead><tr><th scope="col">Quantity</th><th scope="col">Tier</th><th scope="col" class="num">{{ $printMode === 'meter' ? 'Per linear m' : 'Per piece' }}{{ $custom && $garment ? ' incl. front DTF print' : '' }}</th></tr></thead>
                        <tbody>
                            @foreach ($tierRows as $i => $r)
                                @php $next = $tierRows[$i + 1] ?? null; $cur = $qtyForTier >= $r['min'] && (! $next || $qtyForTier < $next['min']); @endphp
                                <tr @if ($cur) class="is-current" aria-current="true" @endif>
                                    <td>{{ $r['range'] }}</td>
                                    <td>{{ $r['label'] }}@if ($r['discountPct']) <span class="small muted">({{ fmt_qty($r['discountPct']) }}% off)</span>@endif</td>
                                    <td class="num">{{ money($r['unit']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="help mt-1">
                    @if ($printMode === 'meter') Length tiers by linear metres per order line, shown for the first material and roll width. Other materials and widths have their own price per metre.
                    @elseif ($printMode) Shown for the smallest size band; larger prints cost more per piece. The tier is based on the quantity of each design.
                    @elseif ($custom) Example based on one front DTF print. Screen printing, extra locations and larger sizes change the price — see the builder.
                    @else The tier is based on the total quantity of this item in one order.
                    @endif
                </p>
            </div>

            <div class="pdp__section"><h2 class="h4">About this product</h2><p>{{ $p->description }}</p></div>

            <div class="pdp__section" id="specs">
                <h2 class="h4">Specifications</h2>
                <div class="table-wrap">
                    <table class="table spec-table"><tbody>
                        @foreach ($p->specs ?? [] as [$label, $value])
                            <tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>
                        @endforeach
                        @if ($garment && ! empty($p->sizes))<tr><th scope="row">Sizes</th><td>{{ implode(', ', $p->sizes) }}</td></tr>@endif
                        @if ($p->colors->isNotEmpty())<tr><th scope="row">Colours</th><td>{{ $p->colors->pluck('name')->implode(', ') }}</td></tr>@endif
                        @if ($methods)<tr><th scope="row">Print methods</th><td>{{ $methods }}</td></tr>@endif
                        @if ($areas)<tr><th scope="row">Print locations</th><td>{{ $areas }}</td></tr>@endif
                        <tr><th scope="row">Order minimum</th><td>{{ ($limits['min'] ?? 1) > 1 ? $limits['min'].' pieces' : '1 piece' }}@if ($custom && in_array('screen', $p->customization['methods'] ?? [], true) && $screenMin) (screen printing: {{ $screenMin }}+)@endif</td></tr>
                    </tbody></table>
                </div>
            </div>

            <div class="pdp__section">
                <h2 class="h4">Delivery &amp; order information</h2>
                <ul class="info-list">
                    <li><x-icon name="truck" /><span>Standard delivery, express delivery or studio pickup are shown at checkout. <strong>Timeframes are confirmed by the MKS team after order review</strong>{{ $custom ? ' and artwork approval' : '' }}.</span></li>
                    @if ($custom)
                        <li><x-icon name="eye" /><span>Every custom order includes an artwork check and a proof for you to approve before printing.</span></li>
                    @else
                        <li><x-icon name="box" /><span>Ready-to-buy item — no artwork needed.</span></li>
                    @endif
                    <li><x-icon name="cash" /><span>Pay by cash on delivery or bank transfer.</span></li>
                    <li><x-icon name="info" /><span>Prices shown are indicative. Final pricing is confirmed on your order or quote.</span></li>
                </ul>
            </div>
        </div>
    </div>
</div>
