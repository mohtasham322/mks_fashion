{{-- Width × height (+ quantity) for one print-only design. Vars: $i, $d, $qtyLabel --}}
<div class="field-row field-row--3 mt-2">
    <div class="field"><label class="label" for="w-{{ $d['uid'] }}">Print width <span class="unit-tag">{{ $d['unit'] }}</span> <span class="req">*</span></label>
        <input class="input" type="number" min="0.1" step="0.1" inputmode="decimal" id="w-{{ $d['uid'] }}" wire:model.live.debounce.400ms="designs.{{ $i }}.width"></div>
    <div class="field"><label class="label" for="h-{{ $d['uid'] }}">Print height <span class="unit-tag">{{ $d['unit'] }}</span> <span class="req">*</span></label>
        <input class="input" type="number" min="0.1" step="0.1" inputmode="decimal" id="h-{{ $d['uid'] }}" wire:model.live.debounce.400ms="designs.{{ $i }}.height"></div>
    <div class="field"><label class="label" for="q-{{ $d['uid'] }}">{{ $qtyLabel }} <span class="req">*</span></label>
        <input class="input" type="number" min="1" step="1" inputmode="numeric" id="q-{{ $d['uid'] }}" wire:model.live.debounce.400ms="designs.{{ $i }}.qty"></div>
</div>
