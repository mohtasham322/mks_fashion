@php use App\Enums\OrderStatus; use App\Enums\PaymentStatus; @endphp
<div>
    <div class="toolbar" role="search">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="o-q">Search orders</label><input class="input" id="o-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Order #, customer, product…"></div>
        <label class="sr-only" for="o-status">Status</label>
        <select class="select" id="o-status" wire:model.live="status"><option value="">All statuses</option>@foreach (OrderStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select>
        <label class="sr-only" for="o-pay">Payment</label>
        <select class="select" id="o-pay" wire:model.live="payment"><option value="">All payments</option>@foreach (PaymentStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select>
        <label class="sr-only" for="o-type">Type</label>
        <select class="select" id="o-type" wire:model.live="type"><option value="">Custom &amp; standard</option><option value="custom">Contains printed garments/products</option><option value="print">Contains print-only (transfers / metres)</option><option value="standard">Ready-made only</option></select>
        <label class="small" for="o-from">From</label><input class="input" type="date" id="o-from" wire:model.live="from">
        <label class="small" for="o-to">To</label><input class="input" type="date" id="o-to" wire:model.live="to">
        <button type="button" class="link-btn small" wire:click="clear">Clear</button>
        <button type="button" class="btn btn--outline btn--sm" wire:click="export"><x-icon name="download" class="icon--sm" />Export CSV</button>
    </div>
    <p class="small muted" role="status" aria-live="polite">{{ plural($orders->total(), 'order') }} · {{ money($sum) }} total (excl. cancelled)</p>

    <div class="panel" wire:loading.class="is-loading">
        @if ($orders->isEmpty())
            <div class="panel__body"><x-empty-state icon="box" title="No orders match" text="Try clearing the filters."><button type="button" class="btn btn--dark btn--sm" wire:click="clear">Clear filters</button></x-empty-state></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Orders</caption>
                <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Work</th><th scope="col">Production</th><th scope="col">Artwork approval</th><th scope="col">Payment</th><th scope="col" class="num">Total</th></tr></thead>
                <tbody>
                    @foreach ($orders as $o)
                        <tr wire:key="o-{{ $o->id }}" @class(['is-muted' => $o->status === OrderStatus::Cancelled])>
                            <td class="cell-main" data-label="Order"><div class="cell-flex"><x-admin.thumb :mockup="$o->items->first()?->mockup" /><div><a class="strong" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a><span class="sub">{{ $o->created_at->format('j M Y, g:i a') }}</span></div></div></td>
                            <td data-label="Customer">{{ $o->customer?->name ?? '—' }}<span class="sub">{{ $o->customer?->company }}</span></td>
                            <td data-label="Work"><x-admin.production :summary="$o->productionSummary()" /></td>
                            <td data-label="Production">
                                <label class="sr-only" for="st-{{ $o->id }}">Production status for {{ $o->number }}</label>
                                <select class="select select--sm" id="st-{{ $o->id }}" wire:change="setStatus({{ $o->id }}, $event.target.value)">
                                    @foreach (OrderStatus::cases() as $s)<option value="{{ $s->value }}" @selected($o->status === $s)>{{ $s->label() }}</option>@endforeach
                                </select>
                            </td>
                            <td data-label="Artwork approval"><x-status-badge :status="$o->artworkSummary()" /></td>
                            <td data-label="Payment"><x-status-badge :status="$o->payment_status" /></td>
                            <td class="num" data-label="Total"><strong>{{ money($o->total) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="panel__body">{{ $orders->links('partials.admin-pagination') }}</div>
        @endif
    </div>
</div>
