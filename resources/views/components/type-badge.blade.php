@props(['type'])
@php $custom = ($type instanceof \App\Enums\PurchaseType ? $type->value : $type) === 'custom'; @endphp
@if ($custom)
    <span class="badge badge--custom"><x-icon name="palette" />Custom print</span>
@else
    <span class="badge badge--standard"><x-icon name="tag" />Ready to buy</span>
@endif
