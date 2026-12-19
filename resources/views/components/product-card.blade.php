{{-- Product card (port of MKS.ui.productCard). Expects a product decorated by CatalogQuery (from, stock_state). --}}
@props(['product'])
@php
    $p = $product;
    $href = route('product', $p);
    $custom = $p->purchase_type === \App\Enums\PurchaseType::Custom;
    $mode = $p->customizationMode();
    $printMode = in_array($mode, ['transfers', 'meter'], true) ? $mode : null;
    $limits = $p->limits ?? [];
    $minLine = $printMode
        ? ($printMode === 'meter' ? 'Prints only · by the linear metre' : 'Prints only · by the piece')
        : ($custom
            ? ((($limits['min'] ?? 1) > 1 ? 'Min '.$limits['min'].' pcs' : 'From 1 piece').(! empty($limits['bulkFrom']) ? ' · bulk '.$limits['bulkFrom'].'+' : ''))
            : (! empty($limits['bulkFrom']) ? 'Bulk pricing '.$limits['bulkFrom'].'+' : ''));
    $colors = $p->colors;
@endphp
<article {{ $attributes->merge(['class' => 'pcard']) }}>
    @php $mainPhoto = $p->mainPhotoUrl(); @endphp
    <div class="pcard__media @if ($mainPhoto) pcard__media--photo @endif">
        @if ($mainPhoto)
            <img src="{{ $mainPhoto }}" alt="{{ $p->name }}" loading="lazy">
        @else
            <x-mockup :spec="\App\Support\Mockup::forProduct($p)" />
        @endif
        <div class="pcard__badges">
            @if (! empty($p->from['off']))<span class="badge badge--sale">{{ $p->from['off'] }}% off</span>@endif
            <x-type-badge :type="$p->purchase_type" />
            @if (($p->stock_state ?? 'in_stock') !== 'in_stock')
                <x-stock-badge :status="$p->stock_state" />
            @endif
        </div>
    </div>
    <div class="pcard__body">
        <span class="pcard__cat">{{ $p->category?->name }}</span>
        <h3 class="pcard__name"><a href="{{ $href }}">{{ $p->name }}</a></h3>
        @php $reviewCount = (int) ($p->review_count ?? 0); @endphp
        @if ($reviewCount > 0)
            <div class="pcard__rating">
                <x-rating-stars :value="$p->review_avg" size="sm" />
                <span><strong>{{ number_format((float) $p->review_avg, 1) }}</strong> ({{ $reviewCount }})<span class="sr-only"> {{ $reviewCount === 1 ? 'review' : 'reviews' }}</span></span>
            </div>
        @endif
        <div class="pcard__meta">
            @if ($colors->isNotEmpty())
                <span class="swatch-dots">
                    @foreach ($colors->take(5) as $c)<span style="background:{{ $c->hex }}" title="{{ $c->name }}"></span>@endforeach
                    @if ($colors->count() > 5)<small>+{{ $colors->count() - 5 }}</small>@endif
                </span>
            @endif
            @if ($minLine)<span>{{ $minLine }}</span>@endif
        </div>
        <div class="pcard__foot">
            <div class="pcard__price">
                <small>From</small> <x-price :amount="$p->from['amount'] ?? 0" />@if (! empty($p->from['short'])) <small>{{ $p->from['short'] }}</small>@endif
                @if (! empty($p->from['off']))
                    <s class="price-was"><span class="sr-only">Was </span>{{ money($p->from['was']) }}</s>
                @endif
            </div>
            @if ($custom)
                <a class="btn btn--sm btn--dark pcard__cta" href="{{ \App\Support\Links::customize($p) }}" aria-label="{{ ($printMode ? 'Order prints: ' : 'Customise ').$p->name }}">{{ $printMode ? 'Order prints' : 'Customise' }}</a>
            @else
                <a class="btn btn--sm btn--outline pcard__cta" href="{{ $href }}" aria-label="View {{ $p->name }}">View</a>
            @endif
        </div>
    </div>
</article>
