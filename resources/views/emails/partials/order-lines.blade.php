@php use App\Support\LineFormatter as LF; $td = 'padding:10px 0;border-bottom:1px solid #ece6db;vertical-align:top;'; @endphp
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:14px;margin:12px 0;">
    @foreach ($order->items as $i)
        <tr>
            <td style="{{ $td }}"><strong>{{ $i->name }}</strong><br><span style="color:#5b6166;font-size:12px;">{{ LF::summary($i) }}</span></td>
            <td style="{{ $td }}padding-left:8px;padding-right:8px;white-space:nowrap;text-align:right;">{{ LF::qtyText($i) }}</td>
            <td style="{{ $td }}white-space:nowrap;text-align:right;">{{ money($i->line_total) }}</td>
        </tr>
    @endforeach
    <tr><td colspan="2" style="padding:8px 0 2px;text-align:right;color:#5b6166;">Subtotal</td><td style="padding:8px 0 2px;text-align:right;">{{ money($order->subtotal) }}</td></tr>
    @if ((float) $order->discount_total)
        <tr><td colspan="2" style="padding:2px 0;text-align:right;color:#5b6166;">Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</td><td style="padding:2px 0;text-align:right;">− {{ money($order->discount_total) }}</td></tr>
    @endif
    <tr><td colspan="2" style="padding:2px 0;text-align:right;color:#5b6166;">Delivery</td><td style="padding:2px 0;text-align:right;">{{ money($order->shipping_total) }}</td></tr>
    <tr><td colspan="2" style="padding:8px 0;text-align:right;font-weight:bold;">Total</td><td style="padding:8px 0;text-align:right;font-weight:bold;font-size:16px;">{{ money($order->total) }}</td></tr>
</table>
