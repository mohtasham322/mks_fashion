<x-emails.layout :preheader="'New order from '.($order->contact['name'] ?? 'a customer').'.'" :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:20px;color:#023341;">New order {{ $order->number }}</h1>
    <p style="margin:0;">{{ $order->contact['name'] ?? '—' }} · {{ $order->contact['phone'] ?? '' }} · {{ $order->contact['email'] ?? '' }}<br>
        {{ collect([$order->shipping_address['city'] ?? null, \Illuminate\Support\Str::headline($order->shipping_method)])->filter()->implode(' · ') }} · {{ $order->payment_method->label() }}</p>
    @include('emails.partials.order-lines', ['order' => $order])
    @if ($order->customer_note)<p style="background:#faf7f1;border-radius:10px;padding:12px 14px;font-size:14px;"><strong>Customer note:</strong> {{ $order->customer_note }}</p>@endif
    @include('emails.partials.button', ['href' => route('admin.orders.show', $order), 'label' => 'Open in admin', 'bg' => '#023341'])
</x-emails.layout>
