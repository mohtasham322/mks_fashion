<x-layouts.admin :title="$product ? $product->name : 'New product'" crumb="Catalogue / Products" active="products">
    <x-slot:actions>
        <a class="btn btn--ghost btn--sm" href="{{ route('admin.products') }}"><x-icon name="arrow-left" class="icon--sm" />Products</a>
        @if ($product)
            <a class="btn btn--outline btn--sm" href="{{ route('admin.reviews', ['product' => $product->id]) }}"><x-icon name="star" class="icon--sm" />Reviews ({{ $product->reviews()->count() }})</a>
        @endif
    </x-slot:actions>
    <livewire:admin.products.edit :product="$product" />
</x-layouts.admin>
