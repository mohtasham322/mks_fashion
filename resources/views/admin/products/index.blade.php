<x-layouts.admin title="Products" crumb="Catalogue" active="products">
    <x-slot:actions><a class="btn btn--primary btn--sm" href="{{ route('admin.products.create') }}"><x-icon name="plus" class="icon--sm" />Add product</a></x-slot:actions>
    <livewire:admin.products.index />
</x-layouts.admin>
