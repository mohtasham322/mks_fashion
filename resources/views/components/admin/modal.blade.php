{{-- Livewire-driven modal (port of ui.modal). Render it inside @if ($open) … @endif; "close" is the Livewire
     action that hides it. Focus is trapped while open; Escape and the backdrop close it. --}}
@props(['title', 'close', 'size' => null, 'id' => 'modal-'.\Illuminate\Support\Str::random(6)])
<div class="modal-backdrop" wire:click.self="{{ $close }}" x-data x-trap.noscroll="true" @keydown.escape.window="$wire.{{ $close }}()">
    <div {{ $attributes->merge(['class' => 'modal'.($size ? ' modal--'.$size : '')]) }} role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
        <div class="modal__head">
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="{{ $close }}" aria-label="Close"><x-icon name="x" /></button>
        </div>
        <div class="modal__body">{{ $slot }}</div>
        @isset($footer)
            <div class="modal__foot">{{ $footer }}</div>
        @endisset
    </div>
</div>
