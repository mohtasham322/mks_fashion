<x-layouts.app page="cart" title="Your cart">
    <div class="container">
        <x-breadcrumbs light :items="[['Home', route('home')], ['Cart']]" />
        <h1 class="mt-2">Your cart</h1>
        <livewire:cart.cart-page />
    </div>
</x-layouts.app>
