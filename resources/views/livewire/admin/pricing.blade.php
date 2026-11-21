@php use App\Livewire\Admin\Pricing; @endphp
<div>
    <div class="a-head"><p>Edit the live prices here. Saved changes apply to the storefront builder, product pages and cart immediately; existing orders keep their prices.</p></div>

    @if ($errors->any())
        <div class="alert alert--danger mb-2" role="alert" tabindex="-1" x-data x-init="$el.focus()"><x-icon name="alert" /><div><strong>Can’t save yet:</strong> {{ $errors->first() }}</div></div>
    @endif

    <form id="pricing-form" wire:submit="save" novalidate x-data x-on:submit="window.onbeforeunload = null">
        <div class="detail">
            <div>
                <section class="panel">
                    <div class="panel__head"><h2>Custom-print prices per piece ({{ $cur }})</h2></div>
                    <div class="panel__body">
                        <div class="table-wrap"><table class="table edit-table table--compact">
                            <caption class="sr-only">Print price by method and location</caption>
                            <thead><tr><th scope="col">Method</th>@foreach (Pricing::AREAS as $a)<th scope="col">{{ $areaLabels[$a] ?? $a }}</th>@endforeach<th scope="col">Setup / location</th><th scope="col">Min qty</th></tr></thead>
                            <tbody>
                                @foreach ($methods as $code => $m)
                                    <tr wire:key="pm-{{ $code }}">
                                        <th scope="row">{{ $m['label'] }}</th>
                                        @foreach (Pricing::AREAS as $a)
                                            <td><input class="input input--sm @error('methods.'.$code.'.prices.'.$a) is-invalid @enderror" type="number" min="0" step="any" wire:model.live.debounce.400ms="methods.{{ $code }}.prices.{{ $a }}" aria-label="{{ $m['label'] }} {{ $areaLabels[$a] ?? $a }} price"></td>
                                        @endforeach
                                        <td><input class="input input--sm" type="number" min="0" step="any" wire:model.live.debounce.400ms="methods.{{ $code }}.setup" aria-label="{{ $m['label'] }} setup fee"></td>
                                        <td><input class="input input--sm" type="number" min="1" wire:model.live.debounce.400ms="methods.{{ $code }}.minQty" aria-label="{{ $m['label'] }} minimum quantity"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                        <p class="help mt-1">Print-only transfers and metre printing are set in <a href="{{ route('admin.print-services') }}">Print services</a>.</p>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2>Quantity tiers</h2></div>
                    <div class="panel__body">
                        @foreach ($tiers as $set => $ts)
                            <div class="mt-2" wire:key="ts-{{ $set }}">
                                <h3 class="h4">{{ $ts['label'] }}</h3>
                                <table class="table edit-table table--compact">
                                    <caption class="sr-only">{{ $ts['label'] }} tiers</caption>
                                    <thead><tr><th scope="col">From qty</th><th scope="col">Label</th><th scope="col">Discount %</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
                                    <tbody>
                                        @foreach ($ts['tiers'] as $i => $t)
                                            <tr wire:key="ts-{{ $set }}-{{ $i }}">
                                                <td><input class="input input--sm" type="number" min="0" step="any" wire:model.live.debounce.400ms="tiers.{{ $set }}.tiers.{{ $i }}.min" aria-label="{{ $ts['label'] }} tier {{ $i + 1 }} minimum quantity"></td>
                                                <td><input class="input input--sm" wire:model.blur="tiers.{{ $set }}.tiers.{{ $i }}.label" aria-label="{{ $ts['label'] }} tier {{ $i + 1 }} label"></td>
                                                <td><input class="input input--sm @error('tiers.'.$set.'.tiers.'.$i.'.discountPct') is-invalid @enderror" type="number" min="0" max="90" step="any" wire:model.live.debounce.400ms="tiers.{{ $set }}.tiers.{{ $i }}.discountPct" aria-label="{{ $ts['label'] }} tier {{ $i + 1 }} discount percent"></td>
                                                <td>@if ($i > 0)<button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeTier('{{ $set }}', {{ $i }})" aria-label="Remove tier"><x-icon name="x" /></button>@endif</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <button type="button" class="btn btn--ghost btn--sm" wire:click="addTier('{{ $set }}')"><x-icon name="plus" class="icon--sm" />Add tier</button>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2>Size surcharges</h2></div>
                    <div class="panel__body"><div class="field-row field-row--3">
                        @foreach ($surcharges as $size => $amt)
                            <div class="field"><label class="label" for="ss-{{ $size }}">{{ $size }} (+{{ $cur }})</label><input class="input" id="ss-{{ $size }}" type="number" min="0" step="any" wire:model.live.debounce.400ms="surcharges.{{ $size }}"></div>
                        @endforeach
                    </div></div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2>Quotes &amp; delivery</h2></div>
                    <div class="panel__body">
                        <div class="field-row">
                            <div class="field"><label class="label" for="qr-q">Quote required above (pieces per line)</label><input class="input" id="qr-q" type="number" min="1" wire:model.live.debounce.400ms="quote.maxInstantQty"></div>
                        </div>
                        <table class="table edit-table table--compact mt-2">
                            <caption class="sr-only">Delivery methods</caption>
                            <thead><tr><th scope="col">Delivery method</th><th scope="col">Fee</th><th scope="col">Customer note</th><th scope="col">Active</th></tr></thead>
                            <tbody>
                                @foreach ($shipping as $code => $s)
                                    <tr wire:key="sh-{{ $code }}">
                                        <td><input class="input input--sm" wire:model.blur="shipping.{{ $code }}.label" aria-label="Delivery method name"></td>
                                        <td><input class="input input--sm" type="number" min="0" step="any" wire:model.blur="shipping.{{ $code }}.fee" aria-label="{{ $s['label'] }} fee"></td>
                                        <td><input class="input input--sm" wire:model.blur="shipping.{{ $code }}.note" aria-label="Note"></td>
                                        <td><label class="check"><input type="checkbox" wire:model="shipping.{{ $code }}.active"><span class="sr-only">{{ $s['label'] }} active</span></label></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <aside>
                <section class="panel" style="position:sticky;top:80px">
                    <div class="panel__head"><h2>Live calculator</h2></div>
                    <div class="panel__body">
                        <div class="field"><label class="label" for="c-p">Product</label><select class="select select--sm" id="c-p" wire:model.live="cPid">@foreach ($calcProducts as $x)<option value="{{ $x->id }}">{{ $x->name }}</option>@endforeach</select></div>
                        <div class="field"><label class="label" for="c-q">Quantity</label><input class="input input--sm" id="c-q" type="number" min="1" wire:model.live.debounce.300ms="cQty"></div>
                        @if ($cp && $garmentMode)
                            <div class="field"><label class="label" for="c-m">Method</label><select class="select select--sm" id="c-m" wire:model.live="cMethod">@foreach ($cp->customization['methods'] ?? [] as $m)<option value="{{ $m }}">{{ $printMethodLabels[$m]['label'] ?? $m }}</option>@endforeach</select></div>
                            <fieldset class="field"><legend class="label">Locations</legend><div class="chips">
                                @foreach ($cp->customization['areas'] ?? [] as $a)
                                    <label class="chip"><input type="checkbox" value="{{ $a }}" wire:model.live="cAreas"><span class="chip__box">{{ $areaLabels[$a] ?? $a }}</span></label>
                                @endforeach
                            </div></fieldset>
                        @endif
                        @if ($est)
                            <hr style="margin:12px 0">
                            @foreach ($est['lines'] as $l)
                                <div @class(['summary-line small', 'muted' => $l['info'] ?? false])><span>{{ $l['label'] }}</span><span>{{ money($l['amount']) }}</span></div>
                            @endforeach
                            @if ($est['tierDiscount'])<div class="summary-line summary-line--discount small"><span>{{ $est['tier']['label'] ?? 'Tier' }} ({{ fmt_number($est['tier']['discountPct'] ?? 0) }}%)</span><span>− {{ money($est['tierDiscount']) }}</span></div>@endif
                            @if ($est['setupFees'])<div class="summary-line small"><span>Setup fees</span><span>{{ money($est['setupFees']) }}</span></div>@endif
                            <div class="summary-total"><span>Total<br><span class="small muted">{{ money($est['unitAvg']) }} / pc</span></span><strong>{{ $est['valid'] ? money($est['total']) : '—' }}</strong></div>
                            @foreach ($est['errors'] as $e)<p class="error-msg mt-1">{{ $e }}</p>@endforeach
                            @if ($est['requiresQuote'])<p class="small mt-1"><span class="badge badge--quote">Quote required</span></p>@endif
                        @endif
                        <p class="help mt-1 mb-0">Uses the values on this page (saved or not).</p>
                    </div>
                </section>
                <div class="panel mt-2"><div class="panel__body">
                    <button type="submit" class="btn btn--primary btn--block" wire:loading.attr="disabled" wire:target="save"><x-icon name="save" />Save pricing</button>
                    <p class="help mt-1 mb-0" role="status">{{ $dirty ? 'Unsaved changes.' : 'All changes saved.' }}</p>
                </div></div>
            </aside>
        </div>
    </form>
    <div x-data x-effect="void (window.onbeforeunload = $wire.dirty ? (e => { e.preventDefault(); e.returnValue = ''; }) : null)"></div>
</div>
