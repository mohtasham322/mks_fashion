@props(['title', 'text' => null, 'id' => 'cta-title'])
<section class="cta-band" aria-labelledby="{{ $id }}">
    <div class="container cta-band__inner">
        <div><h2 id="{{ $id }}">{{ $title }}</h2>@if ($text)<p>{{ $text }}</p>@endif</div>
        <div class="row">{{ $slot }}</div>
    </div>
</section>
