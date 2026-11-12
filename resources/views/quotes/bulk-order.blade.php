<x-layouts.app page="bulk" title="Bulk order & quote request" description="Request a quote for bulk T-shirts, uniforms, hoodies and DTF prints from MKS Fashion.">
    <x-page-hero title="Bulk order & quote request" :crumbs="[['Home', route('home')], ['Bulk order / quote']]">
        <p>Tell us what you need — products, quantities, sizes and artwork. The MKS team reviews every request and replies with a quote.</p>
    </x-page-hero>
    <div class="container">
        <livewire:quotes.bulk-order-form :product="request('product')" :design="request()->integer('design') ?: null" :from-cart="request('from') === 'cart'" />
    </div>
</x-layouts.app>
