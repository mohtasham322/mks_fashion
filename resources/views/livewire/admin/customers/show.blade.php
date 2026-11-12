<div>
    <div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
        <div class="kpi"><div class="kpi__label"><x-icon name="box" />Orders</div><div class="kpi__value">{{ $c->orders->count() }}</div></div>
        <div class="kpi"><div class="kpi__label"><x-icon name="chart" />Total spent</div><div class="kpi__value">{{ money($spent) }}</div></div>
        <div class="kpi"><div class="kpi__label"><x-icon name="tag" />Average order</div><div class="kpi__value">{{ money($avg) }}</div></div>
        <div class="kpi"><div class="kpi__label"><x-icon name="clipboard" />Quotes</div><div class="kpi__value">{{ $c->quotes->count() }}</div></div>
    </div>

    <div class="detail">
        <div>
            <section class="panel">
                <div class="panel__head"><h2>Orders</h2></div>
                @if ($c->orders->isNotEmpty())
                    <div class="table-wrap"><table class="table a-table a-table--stack">
                        <caption class="sr-only">Orders</caption>
                        <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col">Payment</th><th scope="col" class="num">Total</th></tr></thead>
                        <tbody>
                            @foreach ($c->orders as $o)
                                <tr>
                                    <td class="cell-main" data-label="Order">@can('orders')<a class="strong" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a>@else<strong>{{ $o->number }}</strong>@endcan<span class="sub">{{ $o->items->pluck('name')->implode(', ') }}</span></td>
                                    <td data-label="Date">{{ $o->created_at->format('j M Y') }}</td>
                                    <td data-label="Status"><x-status-badge :status="$o->status" /></td>
                                    <td data-label="Payment"><x-status-badge :status="$o->payment_status" /></td>
                                    <td class="num" data-label="Total">{{ money($o->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <div class="panel__body"><p class="muted mb-0">No orders yet.</p></div>
                @endif
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Quotes</h2></div>
                <div class="panel__body">
                    @forelse ($c->quotes as $q)
                        <div class="summary-line">
                            <span>@can('quotes')<a class="strong" href="{{ route('admin.quotes.show', $q) }}">{{ $q->number }}</a>@else<strong>{{ $q->number }}</strong>@endcan · {{ $q->created_at->format('j M Y') }}<br><span class="small muted">{{ $q->items->pluck('name')->implode(', ') }}</span></span>
                            <x-status-badge :status="$q->status" />
                        </div>
                    @empty
                        <p class="muted mb-0">No quotes.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div>
            <section class="panel">
                <div class="panel__head"><h2>Profile</h2>@unless ($c->password)<span class="badge badge--muted">Guest checkout</span>@endunless</div>
                <div class="panel__body">
                    <div class="cell-flex mb-2"><span class="avatar">{{ initials($c->name) }}</span><div><strong>{{ $c->name }}</strong><br><span class="small muted">Customer since {{ $c->created_at->format('j M Y') }}</span></div></div>
                    <dl class="dl">
                        <dt>Email</dt><dd><a href="mailto:{{ $c->email }}">{{ $c->email }}</a></dd>
                        <dt>Phone</dt><dd>{{ $c->phone ?: '—' }}</dd>
                        <dt>Company</dt><dd>{{ $c->company ?: '—' }}</dd>
                        <dt>Address</dt><dd>{{ collect([$c->address, $c->city, $c->postcode])->filter()->implode(', ') ?: '—' }}</dd>
                        <dt>Marketing</dt><dd>{{ $c->marketing_opt_in ? 'Opted in' : 'Not opted in' }}</dd>
                    </dl>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Tags &amp; notes</h2></div>
                <div class="panel__body">
                    <form wire:submit="save" novalidate>
                        <div class="field @error('tags') is-invalid @enderror"><label class="label" for="c-tags">Tags <span class="opt">comma separated</span></label><input class="input" id="c-tags" wire:model="tags">@error('tags')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field @error('notes') is-invalid @enderror"><label class="label" for="c-notes">Staff notes <span class="opt">never shown to the customer</span></label><textarea class="textarea" id="c-notes" wire:model="notes" style="min-height:90px"></textarea>@error('notes')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <button class="btn btn--dark btn--sm mt-2" type="submit" wire:loading.attr="disabled">Save</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</div>
