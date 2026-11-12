<x-account-shell active="artwork" title="Artwork proofs">
    <h1 class="h2" style="font-size:1.8rem">Artwork proofs</h1>
    <p class="muted">Every custom item is checked by the team. Approve proofs to move your order into production.</p>
    @forelse ($artwork as $a)
        <div class="mt-2">
            <p class="small mb-1">@if ($a->order)<a href="{{ route('account.order', $a->order) }}">Order {{ $a->order->number }}</a>@endif · {{ $a->item?->name }}</p>
            <livewire:account.proof-card :artwork="$a" :key="'pc-'.$a->id" />
        </div>
    @empty
        <x-empty-state icon="image" title="No artwork yet" text="Artwork for custom orders will appear here." />
    @endforelse
</x-account-shell>
