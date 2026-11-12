@php use App\Support\LineFormatter as LF; @endphp
<x-emails.layout :preheader="'Quote request from '.($quote->contact['name'] ?? 'a customer').'.'" :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:20px;color:#023341;">New quote request {{ $quote->number }}</h1>
    <p style="margin:0 0 8px;">{{ $quote->contact['name'] ?? '—' }}{{ ! empty($quote->contact['company']) ? ' ('.$quote->contact['company'].')' : '' }} · {{ $quote->contact['phone'] ?? '' }} · {{ $quote->contact['email'] ?? '' }}<br>
        Prefers: {{ $quote->contact['preferred'] ?? '—' }}@if ($quote->deadline) · Needed by {{ $quote->deadline->format('j M Y') }}@endif</p>
    <ul style="margin:0 0 8px;padding-left:20px;font-size:14px;">
        @foreach ($quote->items as $i)<li>{{ $i->name }} — {{ $i->unit === 'm' && ! (float) $i->qty ? 'length to be confirmed' : LF::qtyText($i) }}</li>@endforeach
    </ul>
    <p style="font-size:14px;margin:0;">{{ plural($quote->files->count(), 'artwork file') }}@if ($quote->layout_review) · <strong>layout review needed</strong>@endif</p>
    @if ($quote->instructions)<p style="background:#faf7f1;border-radius:10px;padding:12px 14px;font-size:14px;white-space:pre-line;">{{ $quote->instructions }}</p>@endif
    @include('emails.partials.button', ['href' => route('admin.quotes.show', $quote), 'label' => 'Open in admin', 'bg' => '#023341'])
</x-emails.layout>
