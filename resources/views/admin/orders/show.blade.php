<x-layouts.admin :title="'Order '.$order->number" crumb="Sales / Orders" active="orders">
    <x-slot:actions>
        <a class="btn btn--ghost btn--sm" href="{{ route('admin.orders') }}"><x-icon name="arrow-left" class="icon--sm" />Orders</a>
        <button type="button" class="btn btn--outline btn--sm" onclick="window.print()"><x-icon name="printer" class="icon--sm" />Print job sheet</button>
    </x-slot:actions>
    <livewire:admin.orders.show :order="$order" />
</x-layouts.admin>
