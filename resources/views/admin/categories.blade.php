<x-layouts.admin title="Categories" crumb="Catalogue" active="categories">
    <x-slot:actions><button type="button" class="btn btn--primary btn--sm" x-data @click="Livewire.dispatch('category-new')"><x-icon name="plus" class="icon--sm" />Add category</button></x-slot:actions>
    <livewire:admin.categories />
</x-layouts.admin>
