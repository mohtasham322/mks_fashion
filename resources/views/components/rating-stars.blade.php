{{-- Star rating 0–5 with partial fill (e.g. 4.6). size: sm | md | lg. Decorative copies are hidden from screen readers. --}}
@props(['value' => 0, 'size' => 'md'])
@php
    $v = max(0, min(5, (float) $value));
    $pct = round($v / 5 * 100, 1);
    $label = 'Rated '.rtrim(rtrim(number_format($v, 1), '0'), '.').' out of 5';
@endphp
<span {{ $attributes->merge(['class' => 'rating-stars rating-stars--'.$size]) }} role="img" aria-label="{{ $label }}">
    <span class="rating-stars__base" aria-hidden="true">@for ($i = 0; $i < 5; $i++)<x-icon name="star" />@endfor</span>
    <span class="rating-stars__fill" style="width:{{ $pct }}%" aria-hidden="true">@for ($i = 0; $i < 5; $i++)<x-icon name="star" />@endfor</span>
</span>
