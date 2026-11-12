{{-- Result block for a PrintPricingService transfer() / meter() estimate. --}}
@if (! ($e['valid'] ?? false))
    @foreach ($e['errors'] ?? [] as $x)<p class="error-msg">{{ $x }}</p>@endforeach
@else
    @foreach ($e['lines'] ?? [] as $l)<div class="summary-line small"><span>{{ $l['label'] }}</span><span>{{ money($l['amount']) }}</span></div>@endforeach
    @if (! empty($e['tierDiscount']))<div class="summary-line summary-line--discount small"><span>{{ $e['tier']['label'] ?? 'Tier' }} ({{ fmt_number($e['tier']['discountPct'] ?? 0) }}%)</span><span>− {{ money($e['tierDiscount']) }}</span></div>@endif
    <div class="summary-line"><strong>Total</strong><strong>{{ (($e['priced'] ?? true) === false || (($e['layoutReview'] ?? false) && $unit === 'pcs')) ? 'Layout review' : money($e['total'] ?? 0) }}</strong></div>
    @if (! empty($e['quoteReasons']))<p class="small mb-0"><x-icon name="clipboard" class="icon--sm" /> {{ implode(' ', $e['quoteReasons']) }}</p>@endif
@endif
