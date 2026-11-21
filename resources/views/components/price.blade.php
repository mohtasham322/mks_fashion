{{-- Formatted price (amounts are set by the MKS team in Admin → Pricing). --}}
@props(['amount', 'suffix' => null])
<span>{{ money($amount) }}</span>@if ($suffix) <small>{{ $suffix }}</small>@endif
