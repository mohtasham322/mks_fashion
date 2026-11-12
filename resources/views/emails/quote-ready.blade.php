@php $name = strtok($quote->contact['name'] ?? '', ' ') ?: 'there'; $td = 'padding:8px 0;border-bottom:1px solid #ece6db;'; @endphp
<x-emails.layout :preheader="$rejected ? 'An update on your quote request.' : 'Your quote total is '.money($quote->draftTotal()).'.'" :store-name="$storeName" :subject="$subject">
    @if ($rejected)
        <h1 style="margin:0 0 8px;font-size:22px;color:#023341;">About your quote request {{ $quote->number }}</h1>
        <p>Hi {{ $name }}, unfortunately we can’t take on this request as it stands.</p>
        @if ($reason)<p style="background:#faf7f1;border-radius:10px;padding:12px 14px;font-size:14px;">{{ $reason }}</p>@endif
        <p>If you can change the quantity, deadline or specification, reply to this email and we’ll take another look.</p>
    @else
        <h1 style="margin:0 0 8px;font-size:22px;color:#023341;">Your quote {{ $quote->number }} is ready</h1>
        <p>Hi {{ $name }}, here are our prices for your request.</p>
        @if ($quote->draft_message)<p style="background:#faf7f1;border-radius:10px;padding:12px 14px;font-size:14px;white-space:pre-line;">{{ $quote->draft_message }}</p>@endif
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:14px;margin:12px 0;">
            @foreach ($quote->lines as $l)
                <tr>
                    <td style="{{ $td }}">{{ $l->label }}</td>
                    <td style="{{ $td }}padding-left:8px;padding-right:8px;text-align:right;white-space:nowrap;">{{ fmt_qty($l->qty) }} {{ $l->unit_label ?: 'pcs' }} × {{ money($l->unit_price) }}</td>
                    <td style="{{ $td }}text-align:right;white-space:nowrap;">{{ money($l->lineTotal()) }}</td>
                </tr>
            @endforeach
            @if ((float) $quote->draft_discount)<tr><td colspan="2" style="padding:4px 0;text-align:right;color:#5b6166;">Discount</td><td style="padding:4px 0;text-align:right;">− {{ money($quote->draft_discount) }}</td></tr>@endif
            @if ((float) $quote->draft_shipping)<tr><td colspan="2" style="padding:4px 0;text-align:right;color:#5b6166;">Delivery</td><td style="padding:4px 0;text-align:right;">{{ money($quote->draft_shipping) }}</td></tr>@endif
            <tr><td colspan="2" style="padding:8px 0;text-align:right;font-weight:bold;">Total</td><td style="padding:8px 0;text-align:right;font-weight:bold;font-size:16px;">{{ money($quote->draftTotal()) }}</td></tr>
        </table>
        @if ($quote->validUntil())<p style="font-size:14px;">This quote is valid until <strong>{{ $quote->validUntil()->format('j M Y') }}</strong>.</p>@endif
        @include('emails.partials.button', ['href' => route('account.quote', $quote), 'label' => 'Review & accept quote'])
        <p style="font-size:13px;color:#5b6166;margin:0;">Accepting adds the quoted job to your cart so you can check out with cash on delivery or bank transfer.</p>
    @endif
</x-emails.layout>
