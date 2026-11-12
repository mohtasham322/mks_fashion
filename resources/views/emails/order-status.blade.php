@php
    use App\Enums\OrderStatus;
    $name = strtok($order->contact['name'] ?? '', ' ') ?: 'there';
    $note = $order->histories()->latest('id')->value('note');
@endphp
<x-emails.layout :preheader="$to->customerMessage()" :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:22px;color:#023341;">Order {{ $order->number }}: {{ $to->label() }}</h1>
    <p>Hi {{ $name }}, {{ \Illuminate\Support\Str::lcfirst($to->customerMessage()) }}</p>
    @if ($note)
        <p style="background:{{ $to === OrderStatus::Cancelled ? '#fdecec' : '#faf7f1' }};border-radius:10px;padding:12px 14px;font-size:14px;">{{ $note }}</p>
    @endif
    @if ($to === OrderStatus::Ready && $order->shipping_method === 'pickup')
        <p>Your order is ready to collect from our studio{{ setting('store.contact.address') ? ' at '.setting('store.contact.address') : '' }}.</p>
    @endif
    @include('emails.partials.button', ['href' => route('account.order', $order), 'label' => 'Track your order'])
    <p style="font-size:13px;color:#5b6166;margin:0;">Questions? Just reply to this email.</p>
</x-emails.layout>
