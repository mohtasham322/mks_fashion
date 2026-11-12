<x-layouts.app page="shop" title="Shop all products" description="Browse custom-print T-shirts, hoodies, polos, DTF transfers and ready-to-wear designs from MKS Fashion.">
    <x-page-hero title="Shop all products" :crumbs="[['Home', route('home')], ['Shop']]">
        <p>Custom-print garments and DTF transfers — plus ready-to-wear designs from the MKS studio.</p>
    </x-page-hero>
    <div class="container">
        <livewire:shop.catalog />
    </div>
</x-layouts.app>
