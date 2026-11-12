{{-- Placeholder price (all prices are placeholders the MKS team edits in Admin → Pricing). --}}
@props(['amount', 'suffix' => null])
<span class="ph" title="Placeholder price — the MKS team can edit this in Admin → Pricing">{{ money($amount) }}</span>@if ($suffix) <small>{{ $suffix }}</small>@endif
