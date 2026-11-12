@props(['icon' => 'box', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <div class="empty__art"><x-icon :name="$icon" /></div>
    <h3>{{ $title }}</h3>
    @if ($text)<p>{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())
        <div class="row" style="justify-content:center">{{ $slot }}</div>
    @endif
</div>
