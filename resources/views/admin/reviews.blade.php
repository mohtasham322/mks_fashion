<x-layouts.admin title="Reviews" crumb="Catalogue" active="reviews">
    <x-slot:actions><button type="button" class="btn btn--primary btn--sm" x-data @click="Livewire.dispatch('review-new')"><x-icon name="plus" class="icon--sm" />Add review</button></x-slot:actions>
    <livewire:admin.reviews />
</x-layouts.admin>
