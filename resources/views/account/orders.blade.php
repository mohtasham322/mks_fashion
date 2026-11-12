<x-account-shell active="orders" title="Orders">
    <h1 class="h2" style="font-size:1.8rem">Orders</h1>
    @forelse ($orders as $o)
        @include('account.partials.order-row', ['o' => $o])
    @empty
        <x-empty-state icon="box" title="No orders yet" text="Your orders will appear here after checkout.">
            <a class="btn btn--primary" href="{{ route('shop') }}">Shop now</a>
        </x-empty-state>
    @endforelse
</x-account-shell>
