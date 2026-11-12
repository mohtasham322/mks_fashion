@props(['title' => 'Admin'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#023341">
    <title>{{ $title }} | MKS Fashion</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/brand/favicon-64.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap">
    <style>[x-cloak]{display:none!important}</style>
    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="admin">
    @include('partials.icons')
    <main class="login-wrap" id="main">
        <div class="login-card">
            <img src="{{ asset('assets/img/brand/mks-logo-light.png') }}" alt="MKS Fashion" width="253" height="240">
            {{ $slot }}
        </div>
    </main>
    @include('partials.toasts')
    @livewireScripts
</body>
</html>
