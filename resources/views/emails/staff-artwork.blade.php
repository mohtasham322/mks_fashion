<x-emails.layout :preheader="'Customer '.$actionText.'.'" :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:20px;color:#023341;">Customer {{ $actionText }}</h1>
    <p>Order <strong>{{ $artwork->order->number }}</strong> · {{ $artwork->item?->name }} · {{ $artwork->order->contact['name'] ?? '' }}</p>
    @if ($action === 'changes' && $artwork->customer_notes)
        <p style="background:#fdecec;border-radius:10px;padding:12px 14px;font-size:14px;white-space:pre-line;"><strong>Requested change:</strong><br>{{ $artwork->customer_notes }}</p>
    @elseif ($action === 'approved')
        <p>The artwork is approved for print. Production status is unchanged — move the order forward when you’re ready.</p>
    @else
        <p>A new file ({{ $artwork->file_name }}) is waiting for review.</p>
    @endif
    @include('emails.partials.button', ['href' => route('admin.artwork', ['id' => $artwork->id]), 'label' => 'Open artwork queue', 'bg' => '#023341'])
</x-emails.layout>
