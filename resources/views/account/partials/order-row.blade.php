{{-- One order in a list (account.js orderRow). $o: Order with items + artwork loaded. --}}
@php $first = $o->items->first(); @endphp
<div class="list-row">
    <span class="list-row__thumb">{!! \App\Support\Mockup::forLine($first?->mockup) !!}</span>
    <div class="list-row__main">
        <div class="list-row__title">{{ $o->number }}</div>
        <div class="small muted">{{ $o->created_at->format('j M Y') }} · {{ plural($o->items->sum(fn ($i) => \App\Services\Pricing\PricingService::countUnits($i->unit, $i->order_type->value, (float) $i->qty)), 'item') }} · {{ money($o->total) }}</div>
        <div class="row mt-1" style="gap:6px">
            <x-status-badge :status="$o->status" />
            <x-status-badge :status="$o->artworkSummary()" />
            <x-status-badge :status="$o->payment_status" />
        </div>
    </div>
    <div class="row" style="gap:8px">
        <a class="btn btn--outline btn--sm" href="{{ route('account.order', $o) }}">View order</a>
        @if (in_array($o->status->value, ['delivered', 'shipped'], true))
            <form method="POST" action="{{ route('account.reorder', $o) }}">@csrf
                <button type="submit" class="btn btn--ghost btn--sm"><x-icon name="repeat" class="icon--sm" />Reorder</button>
            </form>
        @endif
    </div>
</div>
