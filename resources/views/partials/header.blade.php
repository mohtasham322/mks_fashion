{{-- Storefront header: announcement, header bar, mobile drawer and search overlay (port of ui/layout.js).
     Data from App\View\Composers\StorefrontComposer: $navCategories, $announcement, $cartCount. --}}
@php
    $nav = [
        ['shop', 'Shop', route('shop'), 'grid'],
        ['customize', 'Custom Printing', route('customize'), 'palette'],
        ['bulk', 'Bulk Orders', route('bulk-order'), 'box'],
        ['services', 'Services', route('services'), 'printer'],
        ['about', 'About', route('about'), 'store'],
        ['faq', 'FAQ', route('faq'), 'info'],
        ['contact', 'Contact', route('contact'), 'message'],
    ];
    $chips = ['Custom T-shirt', 'DTF transfer', 'Hoodie', 'Polo', 'Never Give Up'];
@endphp

<a class="skip-link" href="#main">Skip to content</a>

@if (! empty($announcement['enabled']))
    {{-- One line with a close button. Closing is remembered per device for this exact message,
         so a new message (Admin → Homepage content) shows again for everyone. --}}
    <div class="announce" id="announce" role="region" aria-label="Announcement"
         data-key="{{ substr(md5(json_encode([$announcement['text'] ?? '', $announcement['linkText'] ?? '', $announcement['link'] ?? ''])), 0, 12) }}">
        <p class="announce__msg">
            <span class="announce__text">{{ $announcement['text'] ?? '' }}</span>
            @if (! empty($announcement['link']))
                <a href="{{ site_url($announcement['link']) }}">{{ ($announcement['linkText'] ?? '') ?: 'Learn more' }} →</a>
            @endif
        </p>
        <button type="button" class="announce__close" aria-label="Close announcement"><x-icon name="x" class="icon--sm" /></button>
    </div>
    {{-- Inline so a closed bar is hidden before the page is painted (no flash or jump) --}}
    <script>
        (function () {
            var bar = document.getElementById('announce'), key = 'mks-announce-closed';
            try { if (localStorage.getItem(key) === bar.dataset.key) bar.hidden = true; } catch (e) {}
            bar.querySelector('.announce__close').addEventListener('click', function () {
                bar.hidden = true;
                try { localStorage.setItem(key, bar.dataset.key); } catch (e) {}
            });
        })();
    </script>
@endif

<header class="site-header">
    <div class="container site-header__bar">
        <a class="brand" href="{{ route('home') }}" aria-label="MKS Fashion — home">
            <img src="{{ asset('assets/img/brand/mks-logo-light.png') }}" alt="MKS Fashion" width="253" height="240">
        </a>
        <nav class="main-nav" aria-label="Main">
            <ul>
                @foreach ($nav as [$key, $label, $href])
                    <li><a href="{{ $href }}" @if ($page === $key) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
        <div class="header-actions">
            <button type="button" class="icon-btn" @click="openSearch()" aria-label="Search products (press /)"><x-icon name="search" /></button>
            <a class="icon-btn" href="{{ route('account') }}" aria-label="My account" @if ($page === 'account') aria-current="page" @endif><x-icon name="user" /></a>
            {{-- Count updates live from Livewire: $this->dispatch('cart-updated', count: n) --}}
            <a class="icon-btn" href="{{ route('cart') }}" aria-label="Cart"
               x-data="{ count: {{ (float) $cartCount }} }" @cart-updated.window="count = $event.detail.count ?? count">
                <x-icon name="cart" />
                <span class="count-badge" aria-hidden="true" :data-count="count" x-text="count > 0 ? (count > 99 ? '99+' : count) : ''">{{ $cartCount > 0 ? ($cartCount > 99 ? '99+' : fmt_qty($cartCount)) : '' }}</span>
                <span class="sr-only" x-text="count + (count === 1 ? ' item' : ' items')">{{ plural($cartCount, 'item') }}</span>
            </a>
            <a class="btn btn--primary btn--sm" href="{{ route('customize') }}">Start designing</a>
            <button type="button" class="icon-btn menu-toggle" x-ref="menuToggle" @click="openMenu()" aria-label="Open menu" :aria-expanded="menuOpen.toString()" aria-controls="mobile-menu"><x-icon name="menu" /></button>
        </div>
    </div>
</header>

{{-- Mobile drawer --}}
<div class="drawer-backdrop" :class="{ 'is-open': menuOpen }" :hidden="!menuMounted" @click="closeMenu()" hidden></div>
<aside class="drawer" id="mobile-menu" aria-label="Menu" x-ref="drawer" :class="{ 'is-open': menuOpen }" :hidden="!menuMounted" hidden>
    <div class="drawer__head">
        <img src="{{ asset('assets/img/brand/mks-logo-light.png') }}" alt="MKS Fashion" style="height:48px;width:auto">
        <button type="button" class="icon-btn" @click="closeMenu()" aria-label="Close menu"><x-icon name="x" /></button>
    </div>
    <div class="drawer__body mobile-nav">
        <ul>
            @foreach ($nav as [$key, $label, $href, $icon])
                <li><a href="{{ $href }}" @if ($page === $key) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a></li>
            @endforeach
        </ul>
        <p class="mobile-nav__label">Shop by category</p>
        <ul>
            @foreach ($navCategories as $c)
                <li><a href="{{ route('category', $c) }}"><x-icon :name="$c->icon ?: 'tag'" />{{ $c->name }}</a></li>
            @endforeach
        </ul>
        <p class="mobile-nav__label">Your account</p>
        <ul>
            <li><a href="{{ route('account') }}"><x-icon name="user" />My account</a></li>
            <li><a href="{{ route('cart') }}"><x-icon name="cart" />Cart</a></li>
            @auth
                <li>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button type="submit" class="link-btn" style="display:flex;align-items:center;gap:10px;padding:10px 12px"><x-icon name="logout" />Sign out</button>
                    </form>
                </li>
            @endauth
        </ul>
    </div>
    <div class="drawer__foot"><a class="btn btn--primary btn--block" href="{{ route('customize') }}">Start designing</a></div>
</aside>

{{-- Search overlay (live suggestions via Livewire) --}}
<div class="search-overlay" id="search-overlay" role="dialog" aria-modal="true" aria-label="Search products"
     :hidden="!searchOpen" @click.self="closeSearch()" hidden>
    @if (request()->hasSession())
        <livewire:search-suggest />
    @else
        {{-- Error pages render without the session middleware: plain search form, no live suggestions --}}
        <div class="search-panel">
            <form class="search-panel__form" role="search" action="{{ route('shop') }}">
                <x-icon name="search" />
                <label class="sr-only" for="site-search">Search products</label>
                <input id="site-search" name="q" type="search" placeholder="Search T-shirts, hoodies, DTF…" autocomplete="off" x-ref="searchInput">
                <button type="button" class="btn btn--ghost btn--icon btn--sm" @click="closeSearch()" aria-label="Close search"><x-icon name="x" /></button>
            </form>
        </div>
    @endif
</div>
