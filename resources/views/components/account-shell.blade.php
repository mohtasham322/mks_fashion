{{-- Customer account layout: side nav + main area (account.js shell). --}}
@props(['active' => 'overview', 'title' => 'My account'])
@php
    $user = auth()->user();
    $nav = [
        ['overview', 'Overview', 'home', route('account')],
        ['orders', 'Orders', 'box', route('account.orders')],
        ['quotes', 'Quotes', 'clipboard', route('account.quotes')],
        ['designs', 'Saved designs', 'save', route('account.designs')],
        ['artwork', 'Artwork proofs', 'image', route('account.artwork')],
        ['profile', 'Profile', 'user', route('account.profile')],
    ];
@endphp
<x-layouts.app page="account" :title="$title.($title !== 'My account' ? ' | My account' : '')">
    <div class="container">
        <x-breadcrumbs light :items="$active === 'overview' ? [['Home', route('home')], ['My account']] : [['Home', route('home')], ['My account', route('account')], [$title]]" />
        <div class="account">
            <nav class="account-nav" aria-label="Account">
                <div class="account-nav__user">
                    <span class="avatar">{{ initials($user->name) }}</span>
                    <div><strong>{{ $user->name }}</strong><br><span class="small muted">{{ $user->email }}</span></div>
                </div>
                <ul>
                    @foreach ($nav as [$key, $label, $icon, $href])
                        <li><a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a></li>
                    @endforeach
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit" class="link-btn" style="display:flex;align-items:center;gap:10px;padding:10px 12px;font-weight:600"><x-icon name="logout" />Sign out</button>
                        </form>
                    </li>
                </ul>
            </nav>
            <section id="acc-main" tabindex="-1">
                {{ $slot }}
            </section>
        </div>
    </div>
</x-layouts.app>
