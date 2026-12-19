{{-- Admin shell (port of admin/admin-layout.js): sidebar filtered by the staff member's permissions,
     attention counts, top bar with title + actions slot, signed-in user. --}}
@props(['title' => 'Admin', 'crumb' => 'Admin', 'active' => 'dashboard'])
@php
    use App\Enums\ArtworkStatus;
    use App\Enums\OrderStatus;
    use App\Enums\QuoteStatus;
    $user = auth()->user();
    $counts = [
        'orders' => \App\Models\Order::where('status', OrderStatus::PendingReview)->count(),
        'quotes' => \App\Models\Quote::where('status', QuoteStatus::New)->count(),
        'artwork' => \App\Models\ArtworkFile::whereIn('status', ArtworkStatus::needsStaffAction())->count(),
        'messages' => \App\Models\ContactMessage::where('status', 'new')->count(),
        'reviews' => \App\Models\ProductReview::where('published', false)->count(),
    ];
    // [key, label, route, icon, permission, countKey]
    $nav = [
        [null, [['dashboard', 'Dashboard', 'admin.dashboard', 'chart', null, null]]],
        ['Sales', [
            ['orders', 'Orders', 'admin.orders', 'box', 'orders', 'orders'],
            ['production', 'Production jobs', 'admin.production', 'printer', 'orders', null],
            ['quotes', 'Quote requests', 'admin.quotes', 'clipboard', 'quotes', 'quotes'],
            ['artwork', 'Artwork & proofs', 'admin.artwork', 'image', 'artwork', 'artwork'],
            ['customers', 'Customers', 'admin.customers', 'users', 'customers', null],
            ['messages', 'Messages', 'admin.messages', 'message', 'customers', 'messages'],
        ]],
        ['Catalogue', [
            ['products', 'Products', 'admin.products', 'shirt', 'products', null],
            ['reviews', 'Reviews', 'admin.reviews', 'star', 'products', 'reviews'],
            ['categories', 'Categories', 'admin.categories', 'grid', 'products', null],
            ['inventory', 'Inventory', 'admin.inventory', 'layers', 'products', null],
            ['pricing', 'Pricing rules', 'admin.pricing', 'tag', 'pricing', null],
            ['print-services', 'Print services', 'admin.print-services', 'ruler', 'pricing', null],
        ]],
        ['Marketing', [
            ['discounts', 'Discounts', 'admin.discounts', 'percent', 'discounts', null],
            ['content', 'Homepage content', 'admin.content', 'home', 'content', null],
        ]],
        ['Store', [['settings', 'Settings & staff', 'admin.settings', 'settings', 'settings', null]]],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#023341">
    <title>{{ $title }} | MKS Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/brand/favicon-64.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap">
    <style>[x-cloak]{display:none!important}</style>
    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="admin" x-data="{ side: false }" @keydown.escape.window="side = false">
    @include('partials.icons')
    <a class="skip-link" href="#admin-content">Skip to content</a>
    <div class="admin-shell">
        <div class="drawer-backdrop" :class="{ 'is-open': side }" :hidden="!side" @click="side = false" hidden></div>
        <aside class="admin-side" id="admin-side" aria-label="Admin navigation" :class="{ 'is-open': side }">
            <a class="admin-side__brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset('assets/img/brand/mks-logo-dark.png') }}" alt="MKS Fashion"><span>Admin</span></a>
            <nav class="admin-nav">
                @foreach ($nav as [$group, $items])
                    @php $visible = array_filter($items, fn ($i) => ! $i[4] || $user->hasPermission(\App\Enums\Permission::from($i[4]))); @endphp
                    @continue(! $visible)
                    @if ($group)<p class="admin-nav__label">{{ $group }}</p>@endif
                    <ul>
                        @foreach ($visible as [$key, $label, $route, $icon, $perm, $countKey])
                            @php $c = $countKey ? $counts[$countKey] : 0; @endphp
                            <li><a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif><x-icon :name="$icon" /><span>{{ $label }}</span>@if ($c)<span class="count" aria-label="{{ $c }} need attention">{{ $c }}</span>@endif</a></li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>
            <div class="admin-side__foot"><a href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="external" class="icon--sm" /> View storefront</a></div>
        </aside>

        <div class="admin-main">
            <header class="admin-top">
                <button type="button" class="icon-btn admin-menu-btn" @click="side = true" aria-label="Open navigation" :aria-expanded="side.toString()" aria-controls="admin-side"><x-icon name="menu" /></button>
                <div><div class="crumb">{{ $crumb }}</div><h1 id="admin-title">{{ $title }}</h1></div>
                <div class="admin-top__actions">
                    <div class="row" style="gap:8px">{{ $actions ?? '' }}</div>
                    <div class="admin-user">
                        <span class="avatar avatar--sm">{{ initials($user->name) }}</span>
                        <span class="admin-user__name"><strong class="small">{{ $user->name }}</strong><br><span class="xsmall muted">{{ $user->role->label() }}</span></span>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit" class="btn btn--ghost btn--sm btn--icon" aria-label="Sign out"><x-icon name="logout" /></button>
                        </form>
                    </div>
                </div>
            </header>
            <main class="admin-content" id="admin-content" tabindex="-1">
                {{ $slot }}
            </main>
        </div>
    </div>
    @include('partials.toasts')
    @livewireScripts
</body>
</html>
