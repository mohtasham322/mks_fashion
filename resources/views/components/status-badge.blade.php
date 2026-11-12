{{-- Any status enum with label() + tone(): OrderStatus, PaymentStatus, ArtworkStatus, ArtworkSummary, QuoteStatus… --}}
@props(['status'])
@if ($status)
    <span {{ $attributes->merge(['class' => 'badge badge--'.$status->tone()]) }}><span class="dot"></span>{{ $status->label() }}</span>
@else
    <span class="badge badge--muted">—</span>
@endif
