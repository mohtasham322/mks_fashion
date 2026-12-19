@props([
    'title' => null,
    'description' => 'Custom T-shirt and DTF printing from MKS Fashion. Single pieces and bulk orders, with an indicative price as you design.',
    'page' => '',
    'image' => null,       // absolute or asset-relative social preview image
    'ogType' => 'website',
    'noindex' => null,     // null = automatic (cart, checkout, account, sign-in, errors are never indexed)
])
@php
    $storeName = setting('store.storeName', 'MKS Fashion');
    $fullTitle = $title ? $title.' | '.$storeName : $storeName.' — Custom T-Shirt & DTF Printing | Your Design. Your Style. We Print It.';
    $description = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $description))), 160, '…');
    $noindex ??= request()->routeIs('cart', 'checkout', 'checkout.*', 'account', 'account.*', 'login', 'register', 'password.*')
        || in_array($page, ['404', 'error'], true);
    $ogImage = $image ? (preg_match('#^https?://#', $image) ? $image : asset($image)) : asset('assets/img/brand/mks-logo-light@lg.png');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#023341">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ url()->current() }}">
    @endif
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:locale" content="en_PK">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/img/brand/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/brand/mks-mark-180.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap">
    <style>[x-cloak]{display:none!important}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @include('partials.meta-pixel', ['part' => 'head'])
    {{ $head ?? '' }}
</head>
<body data-page="{{ $page }}" x-data="siteChrome" @keydown.window="onKey($event)">
    @include('partials.icons')
    @include('partials.header', ['page' => $page])

    <main id="main">
        {{ $slot }}
    </main>

    @include('partials.footer')
    @include('partials.whatsapp-button')
    @include('partials.toasts')

    @livewireScripts
    @include('partials.meta-pixel', ['part' => 'events'])
    {{ $scripts ?? '' }}
</body>
</html>
