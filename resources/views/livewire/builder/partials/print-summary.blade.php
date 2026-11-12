{{-- Print-only order summary (print-builder.js summaryHtml). Rendered twice: desktop + mobile. --}}
@php use App\Services\Pricing\PrintPricingService as PP; @endphp
<h2 class="card__title">Order summary <span class="badge badge--placeholder">Indicative</span></h2>
@if ($path === 'transfers')
    @php
        $pcs = collect($lines)->sum('qty');
        $disc = collect($lines)->filter(fn ($e) => $e['valid'])->sum('tierDiscount');
    @endphp
    <p class="small muted mb-1">{{ $mat['label'] ?? '' }} · {{ plural(count($designs), 'design') }} · {{ fmt_number($pcs) }} pcs in total</p>
    @foreach ($designs as $i => $d)
        @php $e = $lines[$d['uid']]; @endphp
        <div class="summary-line">
            <span><strong>{{ $d['name'] ?: 'Design '.($i + 1) }}</strong><br><span class="small muted">{{ (float) $d['width'] && (float) $d['height'] ? PP::dimText($d['width'], $d['height'], $d['unit']).' · ' : '' }}{{ fmt_number($e['qty']) }} pcs{{ $e['tierDiscount'] ? ' · −'.fmt_qty($e['tier']['discountPct']).'%' : '' }}</span></span>
            <span>{{ $e['valid'] ? ($e['layoutReview'] ? 'Layout review' : money($e['total'])) : '—' }}</span>
        </div>
    @endforeach
    @if ($disc)<div class="summary-line summary-line--discount"><span>Quantity discounts (included)</span><span>− {{ money($disc) }}</span></div>@endif
@else
    @php $e = $meterEst; @endphp
    <p class="small muted mb-1">{{ $mat['label'] ?? '' }} · {{ $roll ? $roll['label'].' '.PP::widthText($roll['widthCm']) : '' }} · {{ $mode === 'gang' ? 'gang sheet' : plural(count($designs), 'design').' for arrangement' }}</p>
    @if ($e['valid'])
        @if ($e['ppm'] !== null)<div class="summary-line"><span>Price per linear m</span><span>{{ money($e['ppm']) }}</span></div>@endif
        @foreach ($e['lines'] as $l)<div class="summary-line"><span>{{ $l['label'] }}</span><span>{{ money($l['amount']) }}</span></div>@endforeach
        @if ($e['tierDiscount'])<div class="summary-line summary-line--discount"><span>Length tier: {{ $e['tier']['label'] }} ({{ fmt_qty($e['tier']['discountPct']) }}%)</span><span>− {{ money($e['tierDiscount']) }}</span></div>@endif
        @if (! $e['priced'])<div class="summary-line muted"><span>Printing length</span><span>Confirmed by layout review</span></div>@endif
        @if ($e['nextTier'] && $e['nextTier']['needed'] > 0)
            <div class="tier-hint mt-1"><x-icon name="zap" /><span>Order {{ fmt_qty($e['nextTier']['needed']) }} m more to reach the {{ $e['nextTier']['label'] }} tier ({{ fmt_qty($e['nextTier']['discountPct']) }}% off).</span></div>
        @endif
    @else
        @foreach ($e['errors'] as $x)<p class="error-msg">{{ $x }}</p>@endforeach
    @endif
    @if ($e['quoteReasons'])<div class="alert alert--warn mt-1"><x-icon name="clipboard" /><span>{{ implode(' ', $e['quoteReasons']) }}</span></div>@endif
@endif

<div class="summary-total">
    <span>Total<br><span class="small muted">
        @if ($path === 'meter' && $anyReview)
            {{ $total ? 'Estimate so far '.money($total).' — final after layout review' : 'Priced after layout review' }}
        @elseif ($anyReview)
            Excludes items needing layout review / quote
        @else
            Before delivery
        @endif
    </span></span>
    <strong>{{ ! $allValid ? '—' : ($path === 'meter' && $anyReview ? 'Quote' : (($total || ! $anyReview) ? money($total) : 'Quote')) }}</strong>
</div>
@if ($anyReview && $allValid)
    <p class="small mt-1"><x-icon name="clipboard" class="icon--sm" /> Items needing a quote or layout review go to the “Needs a quote” part of your cart and can’t be checked out until the quote is accepted.</p>
@endif

<div class="mt-2 stack-sm">
    @if ($individual)
        <button type="button" class="btn btn--primary btn--block" wire:click="openQuote"><x-icon name="clipboard" />Request layout review &amp; quote</button>
        <button type="button" class="btn btn--outline btn--block btn--sm" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart"><x-icon name="cart" class="icon--sm" />Add to cart as quote item</button>
    @else
        <button type="button" class="btn btn--primary btn--block" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart">
            <x-icon name="cart" />{{ $editingCartId ? 'Update cart item' : 'Add to cart'.($path === 'transfers' && count($designs) > 1 ? ' ('.count($designs).' designs)' : '') }}
        </button>
        <button type="button" class="btn btn--outline btn--block btn--sm" wire:click="openQuote"><x-icon name="clipboard" class="icon--sm" />Request a quote</button>
    @endif
</div>
<p class="help mt-2 mb-0">No garments are included — prints only. Final price and timeframe are confirmed after artwork review.</p>
