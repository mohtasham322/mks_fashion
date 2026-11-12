{{-- Quantity stepper for a cart line (ui.qtyStepper) --}}
<div class="qty qty--sm">
    <button type="button" wire:click="step({{ $item->id }}, -1)" @disabled($item->qty <= 1) aria-label="Decrease quantity"><x-icon name="minus" class="icon--sm" /></button>
    <input type="number" inputmode="numeric" id="q-{{ $item->id }}" value="{{ (int) $item->qty }}" min="1"
           wire:change="setQty({{ $item->id }}, $event.target.value)" aria-label="Quantity for {{ $item->product?->name }}">
    <button type="button" wire:click="step({{ $item->id }}, 1)" aria-label="Increase quantity"><x-icon name="plus" class="icon--sm" /></button>
</div>
