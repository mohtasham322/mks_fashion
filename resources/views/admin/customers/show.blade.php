<x-layouts.admin :title="$customer->name" crumb="Sales / Customers" active="customers">
    <x-slot:actions>
        <a class="btn btn--ghost btn--sm" href="{{ route('admin.customers') }}"><x-icon name="arrow-left" class="icon--sm" />Customers</a>
        <a class="btn btn--outline btn--sm" href="mailto:{{ $customer->email }}"><x-icon name="mail" class="icon--sm" />Email</a>
    </x-slot:actions>
    <livewire:admin.customers.show :customer="$customer" />
</x-layouts.admin>
