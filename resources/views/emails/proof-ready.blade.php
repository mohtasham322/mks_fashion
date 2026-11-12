@php
    $order = $artwork->order;
    $name = strtok($order->contact['name'] ?? '', ' ') ?: 'there';
    $label = \App\Support\LineFormatter::artworkLabel($artwork->only(['kind', 'design_name', 'width', 'height', 'dim_unit', 'qty', 'area']));
@endphp
<x-emails.layout preheader="Please check your proof and approve it so we can start printing." :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:22px;color:#023341;">Your proof is ready</h1>
    <p>Hi {{ $name }}, we’ve prepared a proof for <strong>{{ $artwork->item?->name }}</strong> ({{ $label }}) on order <strong>{{ $order->number }}</strong>.</p>
    @if ($proof?->note)
        <p style="background:#faf7f1;border-radius:10px;padding:12px 14px;font-size:14px;"><strong>Note from our team:</strong><br>{{ $proof->note }}</p>
    @endif
    <p>Please check the size, position and spelling, then <strong>approve it</strong> or tell us what to change. We only start printing once you approve.</p>
    @include('emails.partials.button', ['href' => route('account.artwork'), 'label' => 'Review your proof'])
    <p style="font-size:13px;color:#5b6166;margin:0;">Sign in with this email address. Checked out as a guest? Use “Forgot password” to set a password.</p>
</x-emails.layout>
