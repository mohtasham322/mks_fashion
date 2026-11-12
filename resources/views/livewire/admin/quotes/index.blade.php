@php use App\Enums\QuoteStatus; use App\Services\Pricing\PrintPricingService as PP; @endphp
<div>
    <div class="toolbar">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="q-q">Search quotes</label><input class="input" id="q-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Quote #, name, company, product…"></div>
        <div class="cat-tabs" style="margin:0" role="toolbar" aria-label="Filter by status">
            <button type="button" class="cat-tab" wire:click="$set('status', '')" aria-pressed="{{ $status === '' ? 'true' : 'false' }}" aria-current="{{ $status === '' ? 'true' : 'false' }}">All <span class="small">({{ $counts->sum() }})</span></button>
            @foreach (QuoteStatus::cases() as $s)
                <button type="button" class="cat-tab" wire:click="$set('status', '{{ $s->value }}')" aria-pressed="{{ $status === $s->value ? 'true' : 'false' }}" aria-current="{{ $status === $s->value ? 'true' : 'false' }}">{{ $s->label() }} <span class="small">({{ $counts[$s->value] ?? 0 }})</span></button>
            @endforeach
        </div>
    </div>
    <div class="panel">
        @if ($quotes->isEmpty())
            <div class="panel__body"><x-empty-state icon="clipboard" title="No quote requests here" text="New requests from the storefront appear in this list." /></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Quote requests</caption>
                <thead><tr><th scope="col">Quote</th><th scope="col">Customer</th><th scope="col">Items</th><th scope="col">Needed by</th><th scope="col">Status</th><th scope="col" class="num">Quoted</th></tr></thead>
                <tbody>
                    @foreach ($quotes as $q)
                        @php
                            $pcs = $q->items->where('unit', '!=', 'm')->sum(fn ($i) => (float) $i->qty);
                            $m = $q->items->where('unit', 'm')->sum(fn ($i) => (float) $i->qty);
                            $soon = $q->deadline && $q->deadline->diffInDays(now(), false) > -7 && in_array($q->status, QuoteStatus::pending(), true);
                        @endphp
                        <tr wire:key="q-{{ $q->id }}">
                            <td class="cell-main" data-label="Quote"><div class="cell-flex"><x-admin.thumb :mockup="$q->items->first()?->mockup" /><div><a class="strong" href="{{ route('admin.quotes.show', $q) }}">{{ $q->number }}</a><span class="sub">{{ $q->created_at->diffForHumans() }}</span></div></div></td>
                            <td data-label="Customer">{{ $q->contact['name'] ?? '—' }}<span class="sub">{{ ($q->contact['company'] ?? '') ?: ($q->contact['city'] ?? '') }}</span></td>
                            <td data-label="Items">{{ $q->items->pluck('name')->implode(', ') }}<span class="sub">{{ collect([$pcs ? fmt_number($pcs).' pcs' : null, $m ? PP::lengthText($m) : null, ! $pcs && ! $m ? 'Length to be confirmed' : null])->filter()->implode(' · ') }}</span>@if ($q->layout_review) <span class="badge badge--quote">Layout review</span>@endif</td>
                            <td data-label="Needed by">{{ $q->deadline?->format('j M Y') ?? '—' }}@if ($soon) <span class="badge badge--danger">Soon</span>@endif</td>
                            <td data-label="Status"><x-status-badge :status="$q->status" /></td>
                            <td class="num" data-label="Quoted">{{ $q->lines->isNotEmpty() ? money($q->draftTotal()) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="panel__body">{{ $quotes->links('partials.admin-pagination') }}</div>
        @endif
    </div>
</div>
