{{-- Tier rows for $tiers[$set] on the Livewire component (wire: tiers.{set}.tiers.{i}.*). --}}
<table class="table edit-table table--compact">
    <caption class="sr-only">{{ $ts['label'] }}</caption>
    <thead><tr><th scope="col">From ({{ $ts['unit'] ?? 'qty' }})</th><th scope="col">Label</th><th scope="col">Discount %</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
    <tbody>
        @foreach ($ts['tiers'] as $i => $t)
            <tr wire:key="tier-{{ $set }}-{{ $i }}">
                <td><input class="input input--sm" type="number" step="any" min="0" wire:model.live.debounce.400ms="tiers.{{ $set }}.tiers.{{ $i }}.min" aria-label="{{ $ts['label'] }} tier {{ $i + 1 }} from"></td>
                <td><input class="input input--sm" wire:model.blur="tiers.{{ $set }}.tiers.{{ $i }}.label" aria-label="Tier label"></td>
                <td><input class="input input--sm @error('tiers.'.$set.'.tiers.'.$i.'.discountPct') is-invalid @enderror" type="number" step="any" min="0" max="90" wire:model.live.debounce.400ms="tiers.{{ $set }}.tiers.{{ $i }}.discountPct" aria-label="Discount percent"></td>
                <td>@if ($i)<button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeTier('{{ $set }}', {{ $i }})" aria-label="Remove tier"><x-icon name="x" /></button>@endif</td>
            </tr>
        @endforeach
    </tbody>
</table>
<button type="button" class="btn btn--ghost btn--sm" wire:click="addTier('{{ $set }}')"><x-icon name="plus" class="icon--sm" />Add tier</button>
