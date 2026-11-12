<x-layouts.admin :title="'Quote '.$quote->number" crumb="Sales / Quote requests" active="quotes">
    <x-slot:actions><a class="btn btn--ghost btn--sm" href="{{ route('admin.quotes') }}"><x-icon name="arrow-left" class="icon--sm" />Quotes</a></x-slot:actions>
    <livewire:admin.quotes.show :quote="$quote" />
</x-layouts.admin>
