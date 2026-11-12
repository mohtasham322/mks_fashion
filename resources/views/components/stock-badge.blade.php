@props(['status'])
@php $s = $status instanceof \App\Enums\StockStatus ? $status : \App\Enums\StockStatus::tryFrom((string) $status); @endphp
@if ($s)
    <span class="badge badge--{{ $s->tone() }}">{{ $s->label() }}</span>
@endif
