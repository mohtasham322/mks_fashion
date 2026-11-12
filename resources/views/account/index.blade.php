<x-account-shell active="overview">
    <h1 class="h2" style="font-size:1.8rem">Hello, {{ strtok($user->name, ' ') }}</h1>
    <p class="muted">Track orders, approve proofs and manage your designs.</p>

    <div class="stat-row mb-3">
        <a class="stat card-link" href="{{ route('account.orders') }}"><div class="stat__label"><x-icon name="box" class="icon--sm" />Open orders</div><div class="stat__value">{{ $openOrders }}</div><div class="stat__sub">{{ $orders->count() }} total</div></a>
        <a class="stat card-link" href="{{ route('account.artwork') }}"><div class="stat__label"><x-icon name="eye" class="icon--sm" />Proofs to review</div><div class="stat__value">{{ $proofs->count() }}</div><div class="stat__sub">Awaiting your approval</div></a>
        <a class="stat card-link" href="{{ route('account.quotes') }}"><div class="stat__label"><x-icon name="clipboard" class="icon--sm" />Quotes</div><div class="stat__value">{{ $quotes->count() }}</div><div class="stat__sub">{{ $readyQuotes->count() }} ready to review</div></a>
        <a class="stat card-link" href="{{ route('account.designs') }}"><div class="stat__label"><x-icon name="save" class="icon--sm" />Saved designs</div><div class="stat__value">{{ $designCount }}</div><div class="stat__sub">In your account</div></a>
    </div>

    @if ($proofs->isNotEmpty())
        <div class="alert alert--warn mb-3"><x-icon name="eye" /><div><strong>{{ plural($proofs->count(), 'proof') }} waiting for you.</strong> Printing starts after you approve.
            @foreach ($proofs as $a)<a href="{{ route('account.order', $a->order) }}">{{ $a->order?->number }} — {{ $a->file_name ?: 'artwork' }}</a>@if (! $loop->last), @endif @endforeach</div></div>
    @endif
    @if ($readyQuotes->isNotEmpty())
        <div class="alert alert--info mb-3"><x-icon name="clipboard" /><div><strong>You have a quote ready.</strong>
            @foreach ($readyQuotes as $q)<a href="{{ route('account.quote', $q) }}">{{ $q->number }}</a>@if (! $loop->last), @endif @endforeach</div></div>
    @endif

    <div class="row row--between mt-3 mb-2"><h2 class="h4 mb-0">Recent orders</h2><a class="arrow-link small" href="{{ route('account.orders') }}">All orders <x-icon name="arrow-right" class="icon--sm" /></a></div>
    @forelse ($orders->take(3) as $o)
        @include('account.partials.order-row', ['o' => $o])
    @empty
        <x-empty-state icon="box" title="No orders yet" text="When you place an order it will appear here.">
            <a class="btn btn--primary" href="{{ route('customize') }}">Start designing</a>
        </x-empty-state>
    @endforelse
</x-account-shell>
