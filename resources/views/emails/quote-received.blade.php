@php use App\Support\LineFormatter as LF; $name = strtok($quote->contact['name'] ?? '', ' ') ?: 'there'; @endphp
<x-emails.layout :preheader="'Quote request '.$quote->number.' received.'" :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:22px;color:#023341;">We received your quote request</h1>
    <p>Hi {{ $name }}, thanks for your request <strong>{{ $quote->number }}</strong>. Our team will review it and send you a quote{{ $quote->deadline ? ' — you asked for it by '.$quote->deadline->format('j M Y') : '' }}.</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:14px;margin:12px 0;">
        @foreach ($quote->items as $i)
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #ece6db;"><strong>{{ $i->name }}</strong></td>
                <td style="padding:8px 0;border-bottom:1px solid #ece6db;text-align:right;white-space:nowrap;">{{ $i->unit === 'm' && ! (float) $i->qty ? 'Length to be confirmed' : LF::qtyText($i) }}</td>
            </tr>
        @endforeach
    </table>
    @if ($quote->layout_review)<p style="font-size:14px;">Some items need a <strong>layout review</strong> — we’ll confirm the final length and price in the quote.</p>@endif
    @include('emails.partials.button', ['href' => route('account.quote', $quote), 'label' => 'View your request'])
    <p style="font-size:13px;color:#5b6166;margin:0;">No account yet? Use “Forgot password” with this email address to open one and follow your quote.</p>
</x-emails.layout>
