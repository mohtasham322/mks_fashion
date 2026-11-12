@php use App\Support\LineFormatter as LF; use App\Support\Mockup; @endphp
<x-account-shell active="orders" :title="'Order '.$order->number">
    @php
        $cur = array_search($order->status, $flow, true);
        $lastNote = $order->histories->last()?->note;
    @endphp
    <p class="mb-1"><a class="arrow-link small" href="{{ route('account.orders') }}"><x-icon name="arrow-left" class="icon--sm" /> All orders</a></p>
    <div class="row row--between"><h1 class="h2 mb-0" style="font-size:1.8rem">Order {{ $order->number }}</h1></div>
    <dl class="status-trio">
        <div><dt>Production</dt><dd><x-status-badge :status="$order->status" /></dd></div>
        <div><dt>Artwork approval</dt><dd><x-status-badge :status="$order->artworkSummary()" /></dd></div>
        <div><dt>Payment</dt><dd><x-status-badge :status="$order->payment_status" /></dd></div>
    </dl>
    <p class="muted">Placed {{ $order->created_at->format('j M Y, g:i a') }}</p>

    <div class="grid-2 mt-2" style="align-items:start">
        <div class="card">
            <h2 class="card__title">Progress</h2>
            @if ($order->status->value === 'cancelled')
                <ol class="timeline"><li class="is-current"><strong>Cancelled</strong><span class="muted">{{ $lastNote }}</span></li></ol>
            @else
                <ol class="timeline">
                    @foreach ($flow as $i => $s)
                        @php $h = $order->histories->where('status', $s->value)->last(); @endphp
                        <li class="{{ $i < $cur ? 'is-done' : ($i === $cur ? 'is-current' : '') }}" @if ($i === $cur) aria-current="step" @endif>
                            <strong>{{ $s->label() }}</strong>
                            @if ($h)<time datetime="{{ $h->created_at->toIso8601String() }}">{{ $h->created_at->format('j M Y, g:i a') }}</time>@else<span class="muted">{{ $i > $cur ? 'Upcoming' : '' }}</span>@endif
                        </li>
                    @endforeach
                </ol>
            @endif
            <p class="small muted mb-0">{{ $order->status->customerMessage() }}</p>
        </div>

        <div class="card">
            <h2 class="card__title">Summary</h2>
            <div class="summary-line"><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
            @if ((float) $order->discount_total)
                <div class="summary-line summary-line--discount"><span>Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</span><span>− {{ money($order->discount_total) }}</span></div>
            @endif
            <div class="summary-line"><span>{{ $shipping?->label ?? 'Delivery' }}</span><span>{{ money($order->shipping_total) }}</span></div>
            <div class="summary-total"><span>Total</span><strong>{{ money($order->total) }}</strong></div>
            <p class="small mt-2 mb-0"><strong>Payment:</strong> {{ $order->payment_method->label() }}<br>
                @if ($order->shipping_address)<strong>{{ $order->shipping_method === 'pickup' ? 'Billing address' : 'Ship to' }}:</strong> {{ $order->shipping_address['address'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }}@endif</p>
            @if ($order->payment_status->value === 'transfer_pending' || ($order->payment_status->value === 'unpaid' && $order->payment_method->value === 'transfer'))
                <div class="alert alert--info mt-2"><x-icon name="bank" /><div class="small">
                    Transfer <strong>{{ money($order->total) }}</strong> to {{ $bank['accountTitle'] ?? '' }} · {{ $bank['bankName'] ?? '' }} · IBAN {{ $bank['iban'] ?? '' }}. Reference: <strong>{{ $order->number }}</strong>.
                </div></div>
            @endif
            <div class="row mt-2">
                <form method="POST" action="{{ route('account.reorder', $order) }}">@csrf<button type="submit" class="btn btn--dark btn--sm"><x-icon name="repeat" class="icon--sm" />Reorder</button></form>
                <a class="btn btn--ghost btn--sm" href="{{ route('contact', ['order' => $order->number]) }}">Get help</a>
            </div>
        </div>
    </div>

    <h2 class="h4 mt-4">Items &amp; artwork</h2>
    @foreach ($order->items as $i)
        <div class="card card--flat mt-2">
            <div class="row" style="flex-wrap:nowrap;align-items:flex-start">
                <span class="list-row__thumb">{!! Mockup::forLine($i->mockup) !!}</span>
                <div style="flex:1;min-width:0">
                    <div class="row row--between"><strong class="list-row__title">{{ $i->name }}</strong><strong>{{ money($i->line_total) }}</strong></div>
                    <p class="small muted mb-0">{{ LF::summary($i) }}{{ ! empty($i->config['sizes']) ? ' · '.LF::sizesText($i->config['sizes']) : '' }} · {{ LF::qtyText($i) }}</p>
                    @if ($i->quote_id)<p class="small mb-0">From a quote</p>@endif
                </div>
            </div>
            <details class="mt-1"><summary class="small">Specifications</summary>
                <table class="table spec-table table--compact"><tbody>@foreach (LF::specRows($i) as [$l, $v])<tr><th scope="row">{{ $l }}</th><td>{{ $v }}</td></tr>@endforeach</tbody></table>
            </details>
            @foreach ($i->artwork as $a)
                <livewire:account.proof-card :artwork="$a" :key="'pc-'.$a->id" />
            @endforeach
        </div>
    @endforeach

    @if ($order->customer_note)
        <div class="card card--flat mt-2"><h3 class="h4">Your note</h3><p class="mb-0">{{ $order->customer_note }}</p></div>
    @endif
</x-account-shell>
