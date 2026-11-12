{{-- Linear-metre length stepper. Vars: $label, $required, $m (meter rules), $stepTxt --}}
<div class="field mt-2">
    <label class="label" for="pb-length">{{ $label }} <span class="unit-tag">linear m</span> @if ($required)<span class="req">*</span>@else<span class="opt">optional</span>@endif</label>
    <div class="row">
        <div class="qty">
            <button type="button" wire:click="stepLength(-1)" aria-label="Decrease length"><x-icon name="minus" class="icon--sm" /></button>
            <input id="pb-length" type="number" inputmode="decimal" min="{{ $m['minLength'] }}" step="{{ ! empty($m['allowDecimal']) ? $m['lengthStep'] : 1 }}" wire:model.live.debounce.400ms="length" aria-describedby="pb-length-help">
            <button type="button" wire:click="stepLength(1)" aria-label="Increase length"><x-icon name="plus" class="icon--sm" /></button>
        </div>
        <span class="small muted">linear metres</span>
    </div>
    <p class="help" id="pb-length-help">Minimum {{ fmt_qty($m['minLength']) }} m, {{ $stepTxt }}. Runs over {{ fmt_qty($m['maxInstantLength']) }} m are quoted.</p>
</div>
