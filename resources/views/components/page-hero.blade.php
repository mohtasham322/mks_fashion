@props(['title', 'crumbs' => []])
<section class="page-hero">
    <div {{ $attributes->merge(['class' => 'container page-hero__inner']) }}>
        <x-breadcrumbs :items="$crumbs" />
        <h1>{{ $title }}</h1>
        {{ $slot }}
    </div>
</section>
