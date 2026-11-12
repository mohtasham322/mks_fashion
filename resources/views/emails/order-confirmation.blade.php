@php
    $transfer = $order->payment_method === \App\Enums\PaymentMethod::BankTransfer;
    $bank = setting('store.bank', []);
    $needsArtwork = $order->items->contains(fn ($i) => $i->requires_artwork_approval);
    $name = strtok($order->contact['name'] ?? '', ' ') ?: 'there';
@endphp
<x-emails.layout :preheader="'We have your order '.$order->number.'. Total '.money($order->total).'.'" :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:22px;color:#023341;">Thanks, {{ $name }} — we have your order</h1>
    <p style="margin:0 0 4px;">Order <strong>{{ $order->number }}</strong> · {{ $order->created_at->format('j M Y') }}</p>
    <p style="margin:0;color:#5b6166;">Payment: {{ $order->payment_method->label() }}</p>

    @include('emails.partials.order-lines', ['order' => $order])

    @if ($transfer)
        <div style="background:#fff4e6;border-radius:10px;padding:14px 16px;margin:16px 0;font-size:14px;">
            <strong>Bank transfer details</strong><br>
            Account title: {{ $bank['accountTitle'] ?? '—' }}<br>
            Bank: {{ $bank['bankName'] ?? '—' }}<br>
            Account number: {{ $bank['accountNumber'] ?? '—' }}@if (! empty($bank['iban']))<br>IBAN: {{ $bank['iban'] }}@endif
            <br>Amount: <strong>{{ money($order->total) }}</strong> · Reference: <strong>{{ $order->number }}</strong>
            @if (! empty($bank['instructions']))<br><span style="color:#5b6166;">{{ $bank['instructions'] }}</span>@endif
        </div>
    @else
        <p>You pay <strong>{{ money($order->total) }}</strong> in cash when your order is delivered.</p>
    @endif

    <h2 style="font-size:16px;color:#023341;margin:20px 0 6px;">What happens next</h2>
    <ul style="margin:0;padding-left:20px;">
        <li>Our team reviews your order{{ $needsArtwork ? ' and artwork' : '' }} and confirms pricing and timeframe.</li>
        @if ($needsArtwork)<li>You’ll receive a proof for each custom item — approve it in your account to start production.</li>@endif
        <li>We’ll email you as your order moves through production and delivery.</li>
    </ul>

    @include('emails.partials.button', ['href' => route('account.order', $order), 'label' => 'View your order'])
    <p style="font-size:13px;color:#5b6166;margin:0;">Checked out as a guest? Use “Forgot password” with this email address to open your account.</p>
</x-emails.layout>
