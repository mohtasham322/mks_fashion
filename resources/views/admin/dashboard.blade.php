<x-layouts.admin title="Dashboard" crumb="Overview" active="dashboard">
    @can('quotes')
        <x-slot:actions><a class="btn btn--primary btn--sm" href="{{ route('admin.quotes', ['status' => 'new']) }}"><x-icon name="clipboard" class="icon--sm" />New quotes</a></x-slot:actions>
    @endcan
    <livewire:admin.dashboard />
</x-layouts.admin>
