@php
    use App\Enums\OrderStatus;
    use App\Services\Pricing\PrintPricingService as PP;
    $delta = function ($cur, $prev) {
        if (! $prev) {
            return '<span class="kpi__delta flat">No prior data</span>';
        }
        $p = (int) round(($cur - $prev) / $prev * 100);

        return '<span class="kpi__delta '.($p > 0 ? 'up' : ($p < 0 ? 'down' : 'flat')).'">'.($p > 0 ? '▲ ' : ($p < 0 ? '▼ ' : '')).abs($p).'% vs previous 30 days</span>';
    };
    $totalOrders = max(1, $statusCounts->sum());
@endphp
<div>
    <div class="a-head"><p>Last 30 days · figures update as orders, quotes and artwork change.</p></div>

    <div class="kpis">
        <a class="kpi" href="{{ route('admin.orders') }}"><div class="kpi__label"><x-icon name="chart" />Sales (30 days)</div><div class="kpi__value">{{ money($sales30) }}</div>{!! $delta($sales30, $salesPrev30) !!}</a>
        <a class="kpi" href="{{ route('admin.orders') }}"><div class="kpi__label"><x-icon name="box" />Orders (30 days)</div><div class="kpi__value">{{ $orders30 }}</div>{!! $delta($orders30, $ordersPrev30) !!}</a>
        <div class="kpi"><div class="kpi__label"><x-icon name="tag" />Avg. order value</div><div class="kpi__value">{{ money($avgOrder) }}</div><span class="kpi__delta flat">Excludes cancelled</span></div>
        <a class="kpi {{ $pendingQuotes ? 'kpi--alert' : '' }}" href="{{ route('admin.quotes') }}"><div class="kpi__label"><x-icon name="clipboard" />Pending quotes</div><div class="kpi__value">{{ $pendingQuotes }}</div><span class="kpi__delta flat">{{ $newQuotes }} new, not yet reviewed</span></a>
        <a class="kpi {{ $artworkNeedsAction ? 'kpi--alert' : '' }}" href="{{ route('admin.artwork') }}"><div class="kpi__label"><x-icon name="image" />Artwork approvals</div><div class="kpi__value">{{ $artworkPending }}</div><span class="kpi__delta flat">{{ $artworkNeedsAction }} need staff action</span></a>
        <a class="kpi {{ $lowStock->isNotEmpty() ? 'kpi--alert' : '' }}" href="{{ route('admin.inventory', ['filter' => 'low']) }}"><div class="kpi__label"><x-icon name="alert" />Low stock variants</div><div class="kpi__value">{{ $lowStock->count() }}</div><span class="kpi__delta flat">{{ $lowStock->where('qty', '<=', 0)->count() }} out of stock</span></a>
    </div>

    <div class="a-grid a-grid--2">
        <section class="panel">
            <div class="panel__head"><h2>Sales — last 14 days</h2><span class="small muted">Open orders: {{ $openOrders }}</span></div>
            <div class="panel__body">
                <div class="chart" role="list" aria-label="Sales per day, last 14 days">
                    @foreach ($series as $s)
                        <div class="chart__bar" role="listitem" tabindex="0" aria-label="{{ $s['date']->format('j M') }}: {{ money($s['total']) }}, {{ plural($s['count'], 'order') }}">
                            <span class="chart__tip">{{ $s['date']->format('j M') }} · {{ money($s['total']) }} · {{ $s['count'] }}</span>
                            <span class="bar" style="height:{{ max(1, round($s['total'] / $maxDay * 100)) }}%"></span>
                        </div>
                    @endforeach
                </div>
                <div class="chart__labels" aria-hidden="true">@foreach ($series as $i => $s)<span>{{ $i % 2 === 0 ? $s['date']->format('j/n') : '' }}</span>@endforeach</div>
            </div>
        </section>
        <section class="panel">
            <div class="panel__head"><h2>Orders by status</h2><a class="small" href="{{ route('admin.orders') }}">All orders</a></div>
            <div class="panel__body"><div class="status-bars">
                @foreach (array_merge(OrderStatus::flow(), [OrderStatus::Cancelled]) as $st)
                    @php $n = (int) ($statusCounts[$st->value] ?? 0); @endphp
                    @continue(! $n)
                    <a class="status-bar" style="text-decoration:none;color:inherit" href="{{ route('admin.orders', ['status' => $st->value]) }}"><span>{{ $st->label() }}</span><span class="track"><span class="fill" style="width:{{ round($n / $totalOrders * 100) }}%"></span></span><strong class="num">{{ $n }}</strong></a>
                @endforeach
            </div></div>
        </section>
    </div>

    <section class="panel mt-2">
        <div class="panel__head"><h2>Open production work</h2><a class="small" href="{{ route('admin.production') }}">Production jobs</a></div>
        <div class="panel__body">
            <div class="kpis" style="margin:0">
                @foreach ([
                    ['shirt', 'Garments to print', fmt_number($openProduction['garmentPcs']).' pcs', 'custom'],
                    ['layers', 'Transfers / stickers', fmt_number($openProduction['transferPcs']).' pcs', 'transfer'],
                    ['ruler', 'Printing by the metre', PP::lengthText($openProduction['meters']), 'meter'],
                    ['palette', 'Other printed items', fmt_number($openProduction['otherCustomPcs']).' pcs', 'custom'],
                    ['tag', 'Ready-made to pick', fmt_number($openProduction['readyPcs']).' pcs', 'standard'],
                    ['clipboard', 'Quoted jobs', (string) $openProduction['quotedJobs'], 'quote'],
                ] as [$icon, $label, $value, $type])
                    <a class="kpi" href="{{ route('admin.production', ['type' => $type]) }}"><div class="kpi__label"><x-icon :name="$icon" />{{ $label }}</div><div class="kpi__value" style="font-size:1.25rem">{{ $value }}</div></a>
                @endforeach
            </div>
            <p class="help mt-1 mb-0">Orders in review, confirmed or in production. Print-only work never uses garment stock.</p>
        </div>
    </section>

    <div class="a-grid a-grid--2 mt-2">
        <section class="panel">
            <div class="panel__head"><h2>Recent orders</h2><a class="small" href="{{ route('admin.orders') }}">View all</a></div>
            <div class="panel__body panel__body--flush"><div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Recent orders</caption>
                <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Status</th><th scope="col" class="num">Total</th></tr></thead>
                <tbody>
                    @foreach ($recentOrders as $o)
                        <tr><td class="cell-main" data-label="Order"><a class="strong" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a><span class="sub">{{ $o->created_at->diffForHumans() }}</span></td><td data-label="Customer">{{ $o->customer?->name ?? '—' }}</td><td data-label="Status"><x-status-badge :status="$o->status" /></td><td class="num" data-label="Total">{{ money($o->total) }}</td></tr>
                    @endforeach
                </tbody>
            </table></div></div>
        </section>
        <section class="panel">
            <div class="panel__head"><h2>Top products (30 days)</h2></div>
            <div class="panel__body">
                @forelse ($topProducts as $i => $p)
                    <div class="summary-line"><span>{{ $i + 1 }}. {{ $p->name }}</span><strong>{{ money($p->total) }}</strong></div>
                @empty
                    <p class="muted">No sales yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="a-grid a-grid--3 mt-2">
        <section class="panel">
            <div class="panel__head"><h2>Quotes to review</h2><a class="small" href="{{ route('admin.quotes') }}">All</a></div>
            <div class="panel__body">
                @forelse ($recentQuotes as $q)
                    @php $m = $q->items->where('unit', 'm')->sum(fn ($i) => (float) $i->qty); $pcs = $q->items->where('unit', '!=', 'm')->sum(fn ($i) => (float) $i->qty); @endphp
                    <div class="summary-line"><span><a class="strong" href="{{ route('admin.quotes.show', $q) }}">{{ $q->number }}</a> · {{ $q->contact['name'] ?? '' }}<br><span class="small muted">{{ $m ? PP::lengthText($m) : plural($pcs, 'pc') }} · {{ $q->items->pluck('name')->implode(', ') }}</span></span><x-status-badge :status="$q->status" /></div>
                @empty
                    <p class="muted mb-0">All caught up.</p>
                @endforelse
            </div>
        </section>
        <section class="panel">
            <div class="panel__head"><h2>Artwork queue</h2><a class="small" href="{{ route('admin.artwork') }}">All</a></div>
            <div class="panel__body">
                @forelse ($artworkQueue as $a)
                    <div class="summary-line"><span><a class="strong" href="{{ route('admin.artwork', ['id' => $a->id]) }}">{{ $a->file_name ?: 'Awaiting file' }}</a><br><span class="small muted">{{ $a->order?->number }} · {{ $a->customer?->name }}</span></span><x-status-badge :status="$a->status" /></div>
                @empty
                    <p class="muted mb-0">No artwork waiting.</p>
                @endforelse
            </div>
        </section>
        <section class="panel">
            <div class="panel__head"><h2>Low stock</h2><a class="small" href="{{ route('admin.inventory', ['filter' => 'low']) }}">Inventory</a></div>
            <div class="panel__body">
                @forelse ($lowStock->take(7) as $s)
                    @php $parts = explode('|', $s->variant_key); @endphp
                    <div class="summary-line">
                        <span>{{ $s->product->name }}<br><span class="small muted">{{ count($parts) > 1 ? \App\Support\Mockup::colorName($parts[0]).' / '.$parts[1] : $parts[0] }}{{ $s->product->purchase_type->value === 'custom' ? ' · blank stock' : '' }}</span></span>
                        <span class="badge badge--{{ $s->qty > 0 ? 'warn' : 'danger' }}">{{ $s->qty > 0 ? $s->qty.' left' : 'Out' }}</span>
                    </div>
                @empty
                    <p class="muted mb-0">Stock levels look healthy.</p>
                @endforelse
                @if ($lowStock->count() > 7)<p class="small mt-1 mb-0"><a href="{{ route('admin.inventory', ['filter' => 'low']) }}">+ {{ $lowStock->count() - 7 }} more</a></p>@endif
            </div>
        </section>
    </div>
</div>
