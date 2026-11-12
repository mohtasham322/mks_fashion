{{-- Builder order summary (customize.js summaryHtml). Rendered twice: desktop sidebar + mobile. --}}
<h2 class="card__title">Order summary <span class="badge badge--placeholder">Indicative</span></h2>
<div class="summary-line"><span><strong>{{ $product->name }}</strong></span><span></span></div>
<p class="small muted mb-1">
    {{ \App\Support\LineFormatter::summary($tmpItem) }}
    @if ($mode === 'garment' && ! empty($config['sizes']))<br>{{ \App\Support\LineFormatter::sizesText($config['sizes']) }}@endif
</p>
@foreach ($est['lines'] as $l)
    <div class="summary-line {{ ! empty($l['info']) ? 'muted small' : '' }}"><span>{{ $l['label'] }}</span><span>{{ money($l['amount']) }}</span></div>
@endforeach
@if ($est['tierDiscount'])
    <div class="summary-line summary-line--discount"><span>Quantity tier: {{ $est['tier']['label'] }} ({{ fmt_qty($est['tier']['discountPct']) }}%)</span><span>− {{ money($est['tierDiscount']) }}</span></div>
@endif
@if ($est['setupFees'])
    <div class="summary-line"><span>Screen setup ({{ plural(count($config['areas'] ?? []), 'location') }})</span><span>{{ money($est['setupFees']) }}</span></div>
@endif

<div class="summary-total">
    <span>Total<br><span class="small muted">{{ $est['qty'] ? money($est['unitAvg']).' avg per piece' : '' }}</span></span>
    <strong>{{ $est['valid'] ? money($est['total']) : '—' }}</strong>
</div>

@foreach ($est['errors'] as $e)
    <div class="alert alert--danger mt-1"><x-icon name="alert" /><span>{{ $e }}</span></div>
@endforeach
@foreach ($est['warnings'] as $w)
    <div class="alert alert--warn mt-1"><x-icon name="info" /><span>{{ $w }}</span></div>
@endforeach
@if ($est['requiresQuote'])
    <div class="alert alert--warn mt-1"><x-icon name="clipboard" /><span><strong>Quote required.</strong> {{ implode(' ', $est['quoteReasons']) }} You can still add it to your cart — it will be sent as a quote request instead of going to checkout.</span></div>
@endif
@if ($est['nextTier'] && $est['valid'])
    <div class="tier-hint mt-1"><x-icon name="zap" /><span>Add <strong>{{ fmt_qty($est['nextTier']['needed']) }} more</strong> to reach the {{ mb_strtolower($est['nextTier']['label']) }} tier ({{ fmt_qty($est['nextTier']['discountPct']) }}% off).</span></div>
@endif
<p class="small mt-1 mb-0"><x-icon name="image" class="icon--sm" /> Artwork:
    @if ($missing)
        {!! $artworkLater ? 'sending later' : '<strong>'.count($missing).' of '.count($artAreas).' still needed</strong>' !!}
    @else
        all {{ count($artAreas) }} added
    @endif
    · proof sent before printing.</p>

<div class="mt-2">
    <button type="button" class="btn btn--primary btn--block" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart">
        <x-icon name="cart" />{{ $editingCartId ? 'Update cart item' : 'Add to cart' }}
    </button>
    <div class="row mt-1" style="gap:8px">
        <button type="button" class="btn btn--outline btn--sm" style="flex:1" wire:click="requestQuote"><x-icon name="clipboard" class="icon--sm" />Request a quote</button>
        <button type="button" class="btn btn--outline btn--sm" style="flex:1" wire:click="openSave"><x-icon name="save" class="icon--sm" />{{ $designId ? 'Update design' : 'Save design' }}</button>
    </div>
</div>
<p class="help mt-2 mb-0">Prices are indicative. Final price and timeframe are confirmed after artwork review. Taxes, if any, shown on invoice.</p>
