@props(['mockup' => null])
<span class="thumb">@if ($mockup){!! \App\Support\Mockup::forLine($mockup) !!}@endif</span>
