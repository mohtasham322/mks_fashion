<x-layouts.app page="cart" title="Checkout">
    <div class="container">
        <x-breadcrumbs light :items="[['Home', route('home')], ['Cart', route('cart')], ['Checkout']]" />
        <livewire:checkout.checkout-page />
    </div>
</x-layouts.app>
