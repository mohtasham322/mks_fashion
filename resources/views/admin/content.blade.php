<x-layouts.admin title="Homepage content" crumb="Marketing" active="content">
    <x-slot:actions>
        <a class="btn btn--ghost btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="external" class="icon--sm" />Preview homepage</a>
        <button type="submit" form="content-form" class="btn btn--primary btn--sm"><x-icon name="save" class="icon--sm" />Publish changes</button>
    </x-slot:actions>
    <livewire:admin.content />
</x-layouts.admin>
