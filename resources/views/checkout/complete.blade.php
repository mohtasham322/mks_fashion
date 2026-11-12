@php use App\Support\LineFormatter as LF; @endphp
<x-layouts.app page="cart" :title="'Order '.$order->number.' received'">
    <div class="container">
        <div class="section" style="padding-top:16px">
            <div class="card card--pad-lg confirm-hero" style="max-width:780px;margin:0 auto" tabindex="-1" x-data x-init="$el.focus()">
                <div class="confirm-hero__icon"><x-icon name="check" /></div>
                <h1 class="h2" style="font-size:clamp(1.6rem,3vw,2.2rem)">Thank you — order received</h1>
                <p class="muted">Your order number is</p>
                <p><span class="ref-code">{{ $order->number }}</span></p>

                @if ($order->payment_method->value === 'transfer')
                    <div class="alert alert--info mt-3" style="text-align:left"><x-icon name="bank" />
                        <div>
                            <strong>Please transfer {{ money($order->total) }} to:</strong><br>
                            {{ $bank['accountTitle'] ?? '' }} · {{ $bank['bankName'] ?? '' }}<br>
                            Account: {{ $bank['accountNumber'] ?? '' }} · IBAN: {{ $bank['iban'] ?? '' }}<br>
                            Reference: <strong>{{ $order->number }}</strong><br>
                            <span class="small">{{ $bank['instructions'] ?? '' }}</span>
                        </div>
                    </div>
                @else
                    <div class="alert alert--info mt-3" style="text-align:left"><x-icon name="cash" /><span>You’ll pay <strong>{{ money($order->total) }}</strong> in cash when your order is {{ $order->shipping_method === 'pickup' ? 'collected' : 'delivered' }}. The team confirms the final amount after reviewing your order.</span></div>
                @endif

                <div class="table-wrap mt-3" style="text-align:left">
                    <table class="table">
                        <caption class="sr-only">Order items</caption>
                        <thead><tr><th scope="col">Item</th><th scope="col" class="num">Qty</th><th scope="col" class="num">Total</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $i)
                                <tr><td><strong>{{ $i->name }}</strong><br><span class="small muted">{{ LF::summary($i) }}</span></td><td class="num">{{ LF::qtyText($i) }}</td><td class="num">{{ money($i->line_total) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="summary mt-2" style="text-align:left">
                    <div class="summary-line"><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
                    @if ((float) $order->discount_total)
                        <div class="summary-line summary-line--discount"><span>Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</span><span>− {{ money($order->discount_total) }}</span></div>
                    @endif
                    <div class="summary-line"><span>{{ $shipping?->label ?? 'Delivery' }}</span><span>{{ money($order->shipping_total) }}</span></div>
                    <div class="summary-total"><span>Total</span><strong>{{ money($order->total) }}</strong></div>
                    <p class="small mb-0 mt-1">Payment method: {{ $order->payment_method->label() }} · <x-status-badge :status="$order->payment_status" /></p>
                </div>

                <h2 class="h4 mt-4">What happens next</h2>
                <ul class="info-list" style="text-align:left">
                    <li><x-icon name="clipboard" /><span>The MKS team reviews your order{{ $needsArtwork ? ' and artwork' : '' }} and confirms pricing and timeframe.</span></li>
                    @if ($needsArtwork)
                        <li><x-icon name="eye" /><span>You’ll receive a proof for each custom item. Approve it in your account to start production.</span></li>
                    @endif
                    @if ($shipping?->note)<li><x-icon name="truck" /><span>{{ $shipping->note }}</span></li>@endif
                </ul>

                <div class="row mt-4" style="justify-content:center">
                    @auth
                        <a class="btn btn--dark" href="{{ route('account') }}">View my account</a>
                    @else
                        <a class="btn btn--dark" href="{{ route('password.request') }}">Set a password to track this order</a>
                    @endauth
                    <a class="btn btn--outline" href="{{ route('shop') }}">Continue shopping</a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
