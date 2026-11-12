<x-layouts.admin title="Discounts" crumb="Marketing" active="discounts">
    <x-slot:actions><button type="button" class="btn btn--primary btn--sm" x-data @click="Livewire.dispatch('discount-new')"><x-icon name="plus" class="icon--sm" />New coupon</button></x-slot:actions>
    <livewire:admin.discounts />
</x-layouts.admin>
