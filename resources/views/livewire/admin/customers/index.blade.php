<div>
    <div class="toolbar">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="c-q">Search customers</label><input class="input" id="c-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Name, email, company, city…"></div>
        <label class="small" for="c-sort">Sort</label>
        <select class="select" id="c-sort" wire:model.live="sort">
            @foreach (\App\Livewire\Admin\Customers\Index::SORTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
        </select>
    </div>
    <p class="small muted" role="status">{{ plural($customers->total(), 'customer') }}</p>
    <div class="panel">
        @if ($customers->isEmpty())
            <div class="panel__body"><x-empty-state icon="users" title="No customers match" text="Try a different search." /></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Customers</caption>
                <thead><tr><th scope="col">Customer</th><th scope="col">Company</th><th scope="col">City</th><th scope="col" class="num">Orders</th><th scope="col" class="num">Quotes</th><th scope="col">Last order</th><th scope="col" class="num">Spent</th></tr></thead>
                <tbody>
                    @foreach ($customers as $c)
                        <tr wire:key="c-{{ $c->id }}">
                            <td class="cell-main" data-label="Customer"><div class="cell-flex"><span class="avatar avatar--sm">{{ initials($c->name) }}</span><div><a class="strong" href="{{ route('admin.customers.show', $c) }}">{{ $c->name }}</a><span class="sub">{{ $c->email }}@unless ($c->password) · guest @endunless</span></div></div></td>
                            <td data-label="Company">{{ $c->company ?: '—' }}</td>
                            <td data-label="City">{{ $c->city ?: '—' }}</td>
                            <td class="num" data-label="Orders">{{ $c->orders_count }}</td>
                            <td class="num" data-label="Quotes">{{ $c->quotes_count }}</td>
                            <td data-label="Last order">{{ $c->last_order_at ? \Illuminate\Support\Carbon::parse($c->last_order_at)->format('j M Y') : '—' }}</td>
                            <td class="num" data-label="Spent"><strong>{{ money((float) $c->spent) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="panel__body">{{ $customers->links('partials.admin-pagination') }}</div>
        @endif
    </div>
</div>
