<x-account-shell active="quotes" title="Quotes">
    <div class="row row--between"><h1 class="h2 mb-0" style="font-size:1.8rem">Quotes</h1><a class="btn btn--dark btn--sm" href="{{ route('bulk-order') }}">New quote request</a></div>
    <div class="mt-3"></div>
    @forelse ($quotes as $q)
        @php
            $pcs = $q->items->where('unit', '!=', 'm')->sum(fn ($i) => (float) $i->qty);
        @endphp
        <div class="list-row">
            <span class="list-row__thumb">{!! \App\Support\Mockup::forLine($q->items->first()?->mockup) !!}</span>
            <div class="list-row__main">
                <div class="list-row__title">{{ $q->number }}</div>
                <div class="small muted">{{ $q->created_at->format('j M Y') }} · {{ $q->items->pluck('name')->implode(', ') }}{{ $pcs ? ' · '.plural($pcs, 'piece') : '' }}</div>
                <div class="mt-1"><x-status-badge :status="$q->status" /></div>
            </div>
            <a class="btn btn--outline btn--sm" href="{{ route('account.quote', $q) }}">View</a>
        </div>
    @empty
        <x-empty-state icon="clipboard" title="No quote requests" text="Request a quote for bulk orders or anything not listed.">
            <a class="btn btn--primary" href="{{ route('bulk-order') }}">Request a quote</a>
        </x-empty-state>
    @endforelse
</x-account-shell>
