@php
    $meterMats = collect($materials)->filter(fn ($m) => $m['forMeter']);
@endphp
<div>
    <div class="a-head"><p>Print-only orders have <strong>no garment</strong> and never use garment stock. Saved changes apply to the storefront builder, cart and quotes immediately.</p></div>

    @if ($errors->any())
        <div class="alert alert--danger mb-2" role="alert" tabindex="-1" x-data x-init="$el.focus()"><x-icon name="alert" /><div><strong>Can’t save yet:</strong> {{ $errors->first() }}</div></div>
    @endif

    <form id="print-form" wire:submit="save" novalidate x-data x-on:submit="window.onbeforeunload = null">
        <div class="detail">
            <div>
                {{-- Ordering units --}}
                <section class="panel">
                    <div class="panel__head"><h2>Ordering units</h2></div>
                    <div class="panel__body">
                        <div class="options" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
                            <label class="option"><input type="checkbox" wire:model.live="paths.transfers"><span class="option__box"><span class="option__check"></span><span><span class="option__title">Pieces</span><span class="option__meta">DTF transfers / print stickers ordered by quantity per design</span></span></span></label>
                            <label class="option"><input type="checkbox" wire:model.live="paths.meter"><span class="option__box"><span class="option__check"></span><span><span class="option__title">Linear metres</span><span class="option__meta">Printing by the metre at a chosen roll width</span></span></span></label>
                        </div>
                        <div class="field mt-2" style="max-width:320px"><label class="label" for="ps-unit">Units customers enter design sizes in</label><select class="select" id="ps-unit" wire:model.live="dimensionUnit"><option value="cm">Centimetres (cm)</option><option value="in">Inches (in)</option></select><p class="help">Size bands and roll widths are always stored in cm.</p></div>
                    </div>
                </section>

                {{-- Materials --}}
                <section class="panel">
                    <div class="panel__head"><h2>Printing materials</h2><button type="button" class="btn btn--ghost btn--sm" wire:click="addMaterial"><x-icon name="plus" class="icon--sm" />Add material</button></div>
                    <div class="panel__body">
                        <div class="table-wrap"><table class="table edit-table table--compact mat-table">
                            <caption class="sr-only">Materials</caption>
                            <thead><tr><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Adhesive</th><th scope="col">Pieces</th><th scope="col">Metres</th><th scope="col">Piece price ×</th><th scope="col">Active</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
                            <tbody>
                                @foreach ($materials as $i => $x)
                                    <tr wire:key="mat-{{ $x['code'] }}">
                                        <td><input class="input input--sm" wire:model.blur="materials.{{ $i }}.label" aria-label="Material name"><span class="sub small muted">{{ $x['code'] }}</span></td>
                                        <td><select class="select select--sm" wire:model="materials.{{ $i }}.kind" aria-label="Type"><option value="transfer">Transfer</option><option value="sticker">Print sticker</option></select></td>
                                        <td class="text-center"><input type="checkbox" wire:model="materials.{{ $i }}.adhesive" aria-label="Self-adhesive"></td>
                                        <td class="text-center"><input type="checkbox" wire:model.live="materials.{{ $i }}.forPieces" aria-label="Sold by pieces"></td>
                                        <td class="text-center"><input type="checkbox" wire:model.live="materials.{{ $i }}.forMeter" aria-label="Sold by metre"></td>
                                        <td><input class="input input--sm" type="number" step="any" min="0" wire:model.live.debounce.400ms="materials.{{ $i }}.pieceMultiplier" aria-label="Piece price multiplier"></td>
                                        <td class="text-center"><input type="checkbox" wire:model.live="materials.{{ $i }}.active" aria-label="Active"></td>
                                        <td>@if (count($materials) > 1)<button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeMaterial({{ $i }})" wire:confirm="Remove this material? Its metre prices are removed too." aria-label="Remove {{ $x['label'] }}"><x-icon name="trash" /></button>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                        <p class="help mt-1 mb-0">Only materials marked <strong>adhesive</strong> are described to customers as self-adhesive stickers.</p>
                        @foreach ($materials as $i => $x)
                            <div class="field mt-1" wire:key="mn-{{ $x['code'] }}"><label class="label small" for="mn-{{ $i }}">Customer note — {{ $x['label'] }}</label><input class="input input--sm" id="mn-{{ $i }}" wire:model.blur="materials.{{ $i }}.note"></div>
                        @endforeach
                    </div>
                </section>

                {{-- Pieces --}}
                <section class="panel">
                    <div class="panel__head"><h2>Pieces — size bands &amp; per-piece prices</h2><button type="button" class="btn btn--ghost btn--sm" wire:click="addBand"><x-icon name="plus" class="icon--sm" />Add band</button></div>
                    <div class="panel__body">
                        <div class="table-wrap"><table class="table edit-table table--compact">
                            <caption class="sr-only">Size bands</caption>
                            <thead><tr><th scope="col">Band</th><th scope="col">Max width (cm)</th><th scope="col">Max height (cm)</th><th scope="col">Price per piece ({{ $cur }})</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
                            <tbody>
                                @foreach ($bands as $i => $b)
                                    <tr wire:key="band-{{ $b['code'] }}">
                                        <td><input class="input input--sm" wire:model.blur="bands.{{ $i }}.label" aria-label="Band name"></td>
                                        <td><input class="input input--sm @error('bands.'.$i.'.maxW') is-invalid @enderror" type="number" step="any" min="0" wire:model.live.debounce.400ms="bands.{{ $i }}.maxW" aria-label="Max width cm"></td>
                                        <td><input class="input input--sm @error('bands.'.$i.'.maxH') is-invalid @enderror" type="number" step="any" min="0" wire:model.live.debounce.400ms="bands.{{ $i }}.maxH" aria-label="Max height cm"></td>
                                        <td><input class="input input--sm" type="number" step="any" min="0" wire:model.live.debounce.400ms="bands.{{ $i }}.price" aria-label="Price per piece"></td>
                                        <td>@if (count($bands) > 1)<button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeBand({{ $i }})" aria-label="Remove band"><x-icon name="x" /></button>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                        <p class="help mt-1">A design uses the smallest band it fits (rotation allowed). Designs bigger than the largest band are flagged “Layout review required”.</p>
                        <div class="field-row field-row--3">
                            <div class="field"><label class="label" for="ps-minq">Minimum pieces per design</label><input class="input" id="ps-minq" type="number" min="1" wire:model.live.debounce.400ms="transfers.minQtyPerDesign"></div>
                            <div class="field"><label class="label" for="ps-step">Quantity increment</label><input class="input" id="ps-step" type="number" min="1" wire:model.live.debounce.400ms="transfers.qtyStep"></div>
                            <div class="field"><label class="label" for="ps-maxq">Quote above (pcs per design)</label><input class="input" id="ps-maxq" type="number" min="1" wire:model.live.debounce.400ms="transfers.maxInstantQtyPerDesign"></div>
                        </div>
                        <h3 class="h4 mt-3">Quantity discounts (per design, pieces)</h3>
                        @include('livewire.admin.partials.tier-editor', ['set' => 'dtf', 'ts' => $tiers['dtf']])
                    </div>
                </section>

                {{-- Metres --}}
                <section class="panel">
                    <div class="panel__head"><h2>Linear metres — roll widths &amp; prices</h2><button type="button" class="btn btn--ghost btn--sm" wire:click="addRoll"><x-icon name="plus" class="icon--sm" />Add roll width</button></div>
                    <div class="panel__body">
                        <p class="unit-note"><x-icon name="info" class="icon--sm" /> A linear metre is 1 m of roll <strong>length</strong> at the roll width — not a square metre.</p>
                        <div class="table-wrap"><table class="table edit-table table--compact">
                            <caption class="sr-only">Roll widths</caption>
                            <thead><tr><th scope="col">Roll</th><th scope="col">Width (cm)</th><th scope="col">Active</th>@foreach ($meterMats as $x)<th scope="col">{{ $x['label'] }} ({{ $cur }} / linear m)</th>@endforeach<th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
                            <tbody>
                                @foreach ($rolls as $i => $rw)
                                    <tr wire:key="roll-{{ $rw['code'] }}">
                                        <td><input class="input input--sm" wire:model.blur="rolls.{{ $i }}.label" aria-label="Roll name"></td>
                                        <td><input class="input input--sm @error('rolls.'.$i.'.widthCm') is-invalid @enderror" type="number" step="any" min="0" wire:model.live.debounce.400ms="rolls.{{ $i }}.widthCm" aria-label="Width cm"></td>
                                        <td class="text-center"><input type="checkbox" wire:model.live="rolls.{{ $i }}.active" aria-label="Active"></td>
                                        @foreach ($meterMats as $x)
                                            <td><input class="input input--sm" type="number" step="any" min="0" wire:model.live.debounce.400ms="ppm.{{ $x['code'] }}.{{ $rw['code'] }}" placeholder="Not offered" aria-label="{{ $x['label'] }} price per linear metre on {{ $rw['label'] }}"></td>
                                        @endforeach
                                        <td>@if (count($rolls) > 1)<button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeRoll({{ $i }})" aria-label="Remove roll width"><x-icon name="x" /></button>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                        <p class="help mt-1">Leave a price empty if that material is not offered on that roll.</p>
                        <div class="field-row field-row--3">
                            <div class="field"><label class="label" for="ps-minl">Minimum length (linear m)</label><input class="input" id="ps-minl" type="number" step="any" min="0.1" wire:model.live.debounce.400ms="meter.minLength"></div>
                            <div class="field"><label class="label" for="ps-lstep">Length increment (m)</label><input class="input" id="ps-lstep" type="number" step="any" min="0.01" wire:model.live.debounce.400ms="meter.lengthStep"></div>
                            <div class="field"><label class="label" for="ps-maxl">Quote above (linear m)</label><input class="input" id="ps-maxl" type="number" step="any" min="1" wire:model.live.debounce.400ms="meter.maxInstantLength"></div>
                        </div>
                        <label class="check mt-2"><input type="checkbox" wire:model.live="meter.allowDecimal"><span>Allow decimal lengths (e.g. 2.5 m)</span></label>
                        <h3 class="h4 mt-3">Length tiers (linear metres)</h3>
                        @include('livewire.admin.partials.tier-editor', ['set' => 'meter', 'ts' => $tiers['meter']])
                        <h3 class="h4 mt-3">Artwork arrangement service</h3>
                        <label class="check"><input type="checkbox" wire:model.live="meter.arrangement.enabled"><span>Offer arrangement (always triggers a layout review)</span></label>
                        <div class="field-row field-row--3 mt-1">
                            <div class="field"><label class="label" for="ps-al">Label</label><input class="input" id="ps-al" wire:model.blur="meter.arrangement.label"></div>
                            <div class="field"><label class="label" for="ps-af">Flat charge ({{ $cur }})</label><input class="input" id="ps-af" type="number" min="0" step="any" wire:model.live.debounce.400ms="meter.arrangement.flatFee"></div>
                            <div class="field"><label class="label" for="ps-ad">Per design ({{ $cur }})</label><input class="input" id="ps-ad" type="number" min="0" step="any" wire:model.live.debounce.400ms="meter.arrangement.perDesignFee"></div>
                        </div>
                    </div>
                </section>
            </div>

            <aside>
                <section class="panel" style="position:sticky;top:80px">
                    <div class="panel__head"><h2>Live calculators</h2></div>
                    <div class="panel__body">
                        <h3 class="h4">Pieces</h3>
                        <div class="field"><label class="label small" for="ct-m">Material</label><select class="select select--sm" id="ct-m" wire:model.live="calcT.material">@foreach (collect($materials)->where('forPieces', true) as $x)<option value="{{ $x['code'] }}">{{ $x['label'] }}</option>@endforeach</select></div>
                        <div class="field-row field-row--3" style="grid-template-columns:1fr 1fr 1fr">
                            <div class="field"><label class="label small" for="ct-w">W ({{ $dimensionUnit }})</label><input class="input input--sm" id="ct-w" type="number" step="any" wire:model.live.debounce.300ms="calcT.w"></div>
                            <div class="field"><label class="label small" for="ct-h">H ({{ $dimensionUnit }})</label><input class="input input--sm" id="ct-h" type="number" step="any" wire:model.live.debounce.300ms="calcT.h"></div>
                            <div class="field"><label class="label small" for="ct-q">Pcs</label><input class="input input--sm" id="ct-q" type="number" wire:model.live.debounce.300ms="calcT.qty"></div>
                        </div>
                        @if (! empty($eT['band']))<p class="small mb-1">Band: <strong>{{ $eT['band']['label'] }}</strong></p>@endif
                        @include('livewire.admin.partials.print-estimate', ['e' => $eT, 'unit' => 'pcs'])

                        <hr>
                        <h3 class="h4">Linear metres</h3>
                        <div class="field"><label class="label small" for="cm-m">Material</label><select class="select select--sm" id="cm-m" wire:model.live="calcM.material">@foreach ($meterMats as $x)<option value="{{ $x['code'] }}">{{ $x['label'] }}</option>@endforeach</select></div>
                        <div class="field"><label class="label small" for="cm-r">Roll width</label><select class="select select--sm" id="cm-r" wire:model.live="calcM.rollWidth">@foreach ($rolls as $rw)<option value="{{ $rw['code'] }}">{{ $rw['label'] }} {{ fmt_qty($rw['widthCm']) }} cm</option>@endforeach</select></div>
                        <div class="field-row" style="grid-template-columns:1fr 1fr">
                            <div class="field"><label class="label small" for="cm-l">Length (m)</label><input class="input input--sm" id="cm-l" type="number" step="any" wire:model.live.debounce.300ms="calcM.length"></div>
                            <div class="field"><label class="label small" for="cm-d">Individual designs</label><input class="input input--sm" id="cm-d" type="number" min="0" wire:model.live.debounce.300ms="calcM.designs"></div>
                        </div>
                        <label class="check small mt-1"><input type="checkbox" wire:model.live="calcM.arrangement"><span>Arrangement service</span></label>
                        @include('livewire.admin.partials.print-estimate', ['e' => $eM, 'unit' => 'm'])
                        <p class="help mt-1 mb-0">Uses the values on this page, saved or not.</p>
                    </div>
                </section>
                <div class="panel mt-2"><div class="panel__body">
                    <button type="submit" class="btn btn--primary btn--block" wire:loading.attr="disabled" wire:target="save"><x-icon name="save" />Save print services</button>
                    <p class="help mt-1 mb-0" role="status">{{ $dirty ? 'Unsaved changes.' : 'All changes saved.' }}</p>
                </div></div>
            </aside>
        </div>
    </form>
    <div x-data x-effect="void (window.onbeforeunload = $wire.dirty ? (e => { e.preventDefault(); e.returnValue = ''; }) : null)"></div>
</div>
