{{-- One cart line (port of cart.js itemHtml). $item is a CartItem with product loaded. --}}
@php
    use App\Enums\OrderType;
    use App\Support\LineFormatter as LF;

    $p = $item->product;
    $type = LF::type($item);
    $cfg = $item->config ?? [];
    $href = $type === OrderType::Quote
        ? ($item->quote && auth()->check() ? route('account.quote', $item->quote) : route('account'))
        : ($p ? route('product', $p) : '#');
    $garment = $p && $p->pricing_model?->value === 'garment' && $type !== OrderType::Quote;
    $standard = $type === OrderType::Standard;
    $title = $type === OrderType::Transfer
        ? (($cfg['design']['name'] ?? '') ?: 'Untitled design').(! empty($cfg['design']['ref']) ? ' · ref '.$cfg['design']['ref'] : '')
        : ($type === OrderType::Quote ? 'Quoted job '.($cfg['quoteNumber'] ?? '') : ($p?->name ?? 'Item'));
    $m = $item->mockup ?? [];
    $hasArt = ! empty($m['art']);
    $bd = $item->breakdown ?? [];
    [$badgeTone, $badgeIcon, $badgeLabel] = LF::typeBadge($item);
    $files = collect($item->artwork ?? [])->filter(fn ($f) => ! empty($f['fileName']))->map(fn ($f) => LF::artworkLabel($f).': '.$f['fileName'])->implode(' · ');
    $size = array_key_first($cfg['sizes'] ?? []);
@endphp
<article class="cart-item" wire:key="ci-{{ $item->id }}">
    <a class="cart-item__img" href="{{ $href }}" tabindex="-1" aria-hidden="true">
        {{-- Ready-to-wear: the product's current main photo; otherwise the mockup (with the customer's artwork). --}}
        @if ($standard && ($linePhoto = $p?->mainPhotoUrl()))
            {!! \App\Support\Mockup::photo($linePhoto) !!}
        @else
            {!! \App\Support\Mockup::render(['kind' => $m['kind'] ?? 'tee', 'color' => $m['color'] ?? 'white', 'graphic' => $hasArt ? null : ($m['graphic'] ?? null), 'art' => $m['art'] ?? null, 'label' => $title]) !!}
        @endif
    </a>
    <div style="min-width:0">
        <div class="cart-item__top">
            <div>
                <a class="cart-item__name" href="{{ $href }}">{{ $title }}</a>
                @if ($type === OrderType::Transfer)<p class="cart-item__meta mb-0"><strong>{{ $p?->name }}</strong></p>@endif
                <p class="cart-item__meta mb-0">{{ LF::summary($item) }}</p>
                @if ($garment && ! empty($cfg['sizes']))
                    <div class="breakdown mt-1">@foreach ($cfg['sizes'] as $s => $q)<span>{{ $s }} × {{ $q }}</span>@endforeach</div>
                @endif
                @if ($files)<p class="cart-item__meta mb-0"><x-icon name="image" class="icon--sm" /> {{ $files }}</p>@endif
                @if ($item->notes)<p class="cart-item__meta mb-0">Note: {{ $item->notes }}</p>@endif
            </div>
            <div class="cart-item__price">
                {{ $item->priced ? money($item->line_total) : 'To be quoted' }}
                <small>{{ LF::qtyText($item) }}</small>
                <small>{{ LF::unitPriceText($item) }}</small>
            </div>
        </div>

        <div class="cart-item__flags">
            <span class="badge badge--{{ $badgeTone }}"><x-icon :name="$badgeIcon" />{{ $badgeLabel }}</span>
            @if ($item->requires_quote)
                <span class="badge badge--quote"><x-icon name="clipboard" />{{ $item->layout_review ? 'Layout review required' : 'Quote required' }}</span>
            @endif
            @if ($item->requires_artwork_approval)<span class="badge badge--warn"><x-icon name="eye" />Artwork approval required</span>@endif
            @if ($item->artwork_later)<span class="badge badge--muted">Artwork to follow</span>@endif
        </div>
        @if ($item->requires_quote && $item->quote_reasons)
            <p class="small muted mb-0">{{ implode(' ', $item->quote_reasons) }}</p>
        @endif

        <details>
            <summary>Specifications &amp; price breakdown</summary>
            <table class="table spec-table table--compact"><tbody>
                @foreach (LF::specRows($item) as [$label, $value])<tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>@endforeach
            </tbody></table>
            <table class="table table--compact"><caption class="sr-only">Price breakdown</caption><tbody>
                @foreach ($bd['lines'] ?? [] as $l)
                    @continue(! empty($l['info']))
                    <tr><td>{{ $l['label'] }}</td><td class="num">{{ money($l['amount']) }}</td></tr>
                @endforeach
                @if (! empty($bd['tierDiscount']))
                    <tr><td>{{ $type === OrderType::Quote ? 'Quote discount' : 'Quantity discount'.(! empty($bd['tier']) ? ' — '.$bd['tier']['label'].' ('.fmt_qty($bd['tier']['discountPct']).'%)' : '') }}</td><td class="num">− {{ money($bd['tierDiscount']) }}</td></tr>
                @endif
                @if (! empty($bd['setupFees']) && $type !== OrderType::Meter)
                    <tr><td>Setup fees</td><td class="num">{{ money($bd['setupFees']) }}</td></tr>
                @endif
                <tr><th scope="row">Line total</th><th class="num">{{ $item->priced ? money($item->line_total) : 'To be quoted' }}</th></tr>
            </tbody></table>
        </details>

        <div class="cart-item__controls">
            @if ($type === OrderType::Transfer)
                <label class="small muted" for="q-{{ $item->id }}">Pieces</label>
                @include('livewire.cart.partials.qty', ['item' => $item])
                <a class="btn btn--ghost btn--sm" href="{{ route('customize', ['cartItem' => $item->id]) }}"><x-icon name="edit" class="icon--sm" />Edit design &amp; size</a>
            @elseif ($type === OrderType::Meter)
                <a class="btn btn--outline btn--sm" href="{{ route('customize', ['cartItem' => $item->id]) }}"><x-icon name="ruler" class="icon--sm" />Edit length, roll &amp; artwork</a>
            @elseif ($type === OrderType::Quote)
                <a class="btn btn--ghost btn--sm" href="{{ $href }}"><x-icon name="clipboard" class="icon--sm" />View quote {{ $cfg['quoteNumber'] ?? '' }}</a>
            @elseif ($p && $standard && $garment)
                <label class="sr-only" for="c-{{ $item->id }}">Colour</label>
                <select class="select select--sm" id="c-{{ $item->id }}" wire:change="setColor({{ $item->id }}, $event.target.value)">
                    @foreach ($p->colors as $c)<option value="{{ $c->code }}" @selected($c->code === ($cfg['color'] ?? null))>{{ $c->name }}</option>@endforeach
                </select>
                <label class="sr-only" for="s-{{ $item->id }}">Size</label>
                <select class="select select--sm" id="s-{{ $item->id }}" wire:change="setSize({{ $item->id }}, $event.target.value)">
                    @foreach ($p->sizes ?? [] as $s)
                        @php $n = $p->inventory->firstWhere('variant_key', ($cfg['color'] ?? '').'|'.$s)?->qty; @endphp
                        <option value="{{ $s }}" @selected($s === $size) @disabled($n === 0 && $s !== $size)>Size {{ $s }}{{ $n === 0 ? ' (out of stock)' : '' }}</option>
                    @endforeach
                </select>
                @include('livewire.cart.partials.qty', ['item' => $item])
            @elseif ($p && $standard)
                @php $opt = $p->options[0] ?? null; @endphp
                @if ($opt)
                    <label class="sr-only" for="o-{{ $item->id }}">{{ $opt['label'] }}</label>
                    <select class="select select--sm" id="o-{{ $item->id }}" wire:change="setOption({{ $item->id }}, @js($opt['id']), $event.target.value)">
                        @foreach ($opt['values'] as $v)<option value="{{ $v['id'] }}" @selected($v['id'] === ($cfg['options'][$opt['id']] ?? null))>{{ $v['label'] }}</option>@endforeach
                    </select>
                @endif
                @include('livewire.cart.partials.qty', ['item' => $item])
            @elseif ($p && $garment)
                <button type="button" class="btn btn--outline btn--sm" wire:click="openSizes({{ $item->id }})"><x-icon name="edit" class="icon--sm" />Edit sizes &amp; qty</button>
                <a class="btn btn--ghost btn--sm" href="{{ route('customize', ['cartItem' => $item->id]) }}"><x-icon name="palette" class="icon--sm" />Edit design</a>
            @elseif ($p)
                @include('livewire.cart.partials.qty', ['item' => $item])
                <a class="btn btn--ghost btn--sm" href="{{ route('customize', ['cartItem' => $item->id]) }}"><x-icon name="palette" class="icon--sm" />Edit design</a>
            @endif
            <button type="button" class="link-btn link-btn--danger small" wire:click="remove({{ $item->id }})"><x-icon name="trash" class="icon--sm" /> Remove</button>
        </div>

        @if (isset($itemErrors[$item->id]))
            <p class="error-msg mt-1" role="alert">{{ $itemErrors[$item->id] }}</p>
        @endif
    </div>
</article>
