@php
    use App\Support\LineFormatter as LF;
    use App\Support\Mockup;
    use App\Support\PrivateFiles;
    $c = $product->customization ?? [];
    $n = 0;
    $tmpItem = new \App\Models\CartItem(['product_id' => $product->id, 'order_type' => 'custom', 'unit' => 'pcs', 'qty' => $est['qty'], 'config' => $config]);
    $tmpItem->setRelation('product', $product);
    $accept = '.png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf';
@endphp
<div x-data @builder-problems.window="$nextTick(() => { const b = document.getElementById('builder-problems'); if (b) { b.scrollIntoView({ behavior: 'smooth', block: 'center' }); b.focus({ preventScroll: true }); } })">

    @if ($editingCartId)
        <div class="alert alert--info mt-3"><x-icon name="edit" /><span>You are editing an item in your cart. <a href="{{ route('cart') }}">Back to cart</a></span></div>
    @elseif ($designId)
        <div class="alert alert--info mt-3"><x-icon name="save" /><span>Loaded saved design <strong>{{ $designName }}</strong>. Changes are saved when you choose “Update design”.</span></div>
    @endif

    @if ($problems)
        <div class="alert alert--danger mt-3" role="alert" tabindex="-1" id="builder-problems"><x-icon name="alert" />
            <div><strong>A few things need attention:</strong><ul class="mb-0">@foreach ($problems as $p)<li>{{ $p }}</li>@endforeach</ul></div>
        </div>
    @endif

    <div class="builder">
        {{-- Preview + summary (sticky on desktop) --}}
        <div class="builder__stage">
            <div class="stage" aria-live="polite" wire:loading.class="is-loading" wire:target="uploads">
                {!! $stage !!}
                <div class="stage__toolbar">
                    @if ($hasBack)
                        <div class="seg" role="group" aria-label="Preview side">
                            <button type="button" wire:click="setView('front')" aria-pressed="{{ $side === 'front' ? 'true' : 'false' }}">Front</button>
                            <button type="button" wire:click="setView('back')" aria-pressed="{{ $side === 'back' ? 'true' : 'false' }}">Back</button>
                        </div>
                    @else
                        <span></span>
                    @endif
                    <span class="badge badge--placeholder" style="background:#fff">Preview only</span>
                </div>
                <p class="stage__hint">
                    {{ $hasArt ? 'Dashed boxes show print areas. Final placement is confirmed on your proof.'
                        : 'Upload artwork to see it on the '.($stageKind === 'sheet' ? 'transfer sheet' : 'garment').'.' }}
                </p>
            </div>
            <div class="summary" id="summary-desktop">@include('livewire.builder.partials.garment-summary')</div>
        </div>

        <form wire:submit="addToCart" novalidate aria-label="Customise your product">
            {{-- 1. Product --}}
            <section class="builder-step" aria-labelledby="st-{{ ++$n }}">
                <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Product</h2><p>Switching keeps compatible choices.</p></div></div>
                <div class="options" role="radiogroup" aria-label="Product">
                    @foreach ($products as $p)
                        <label class="option" wire:key="pr-{{ $p->id }}">
                            <input type="radio" wire:model.live="productId" value="{{ $p->id }}">
                            <span class="option__box">
                                <span style="width:44px;height:44px;flex:none">{!! Mockup::render(Mockup::forProduct($p)) !!}</span>
                                <span><span class="option__title">{{ $p->name }}</span><span class="option__meta">from {{ money($fromPrices[$p->id]['amount']) }}</span></span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="help mt-1"><a href="{{ route('product', $product) }}">Product details &amp; specs →</a></p>
            </section>

            {{-- Colour --}}
            @if ($mode === 'garment' && $product->colors->isNotEmpty())
                <section class="builder-step" aria-labelledby="st-{{ ++$n }}">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Garment colour</h2><p>{{ Mockup::colorName($color) }}</p></div></div>
                    <div class="swatches" role="radiogroup" aria-label="Garment colour">
                        @foreach ($product->colors as $col)
                            <label class="swatch" title="{{ $col->name }}"><input type="radio" wire:model.live="color" value="{{ $col->code }}" aria-label="{{ $col->name }}"><span class="swatch__chip" style="background:{{ $col->hex }}"></span></label>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Options (e.g. fabric weight) --}}
            @foreach ($product->options ?? [] as $o)
                <section class="builder-step" aria-labelledby="st-{{ ++$n }}" wire:key="opt-{{ $product->id }}-{{ $o['id'] }}">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">{{ $o['label'] }}</h2></div></div>
                    <div class="options" role="radiogroup" aria-label="{{ $o['label'] }}">
                        @foreach ($o['values'] as $v)
                            <label class="option">
                                <input type="radio" wire:model.live="options.{{ $o['id'] }}" value="{{ $v['id'] }}">
                                <span class="option__box"><span class="option__check" aria-hidden="true"></span>
                                    <span><span class="option__title">{{ $v['label'] }}</span>@if (in_array($v['id'], $rules['quoteRules']['quoteOnlyOptionIds'] ?? [], true))<span class="option__meta">Priced by quote</span>@endif</span>
                                    <span class="option__price">{{ ! empty($v['priceDelta']) ? '+'.money($v['priceDelta']) : 'Base' }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- Quantity --}}
            @if ($mode === 'garment')
                <section class="builder-step" id="step-qty" aria-labelledby="st-{{ ++$n }}">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Quantity by size</h2><p>Mix sizes in one order — the bulk tier uses the total.</p></div></div>
                    <div class="size-grid">
                        @foreach ($product->sizes ?? [] as $s)
                            <div class="size-cell {{ ((int) ($sizes[$s] ?? 0)) > 0 ? 'has-qty' : '' }}" wire:key="sz-{{ $product->id }}-{{ $s }}">
                                <label for="sz-{{ $s }}">{{ $s }}</label>
                                <small>@if (! empty($rules['sizeSurcharges'][$s]))+{{ money($rules['sizeSurcharges'][$s]) }}@else&nbsp;@endif</small>
                                <input id="sz-{{ $s }}" type="number" min="0" max="5000" inputmode="numeric" wire:model.live.debounce.300ms="sizes.{{ $s }}" placeholder="0" aria-describedby="sz-h-{{ $s }}">
                                <small id="sz-h-{{ $s }}">{{ $sizeHints[$s] ?? '' }}</small>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 mb-0"><strong>Total: {{ $est['qty'] }} pieces</strong> <span class="small muted">{{ $methodRule && $methodRule['minQty'] > 1 ? '('.$methodRule['label'].' minimum '.$methodRule['minQty'].')' : '' }}</span></p>
                    <p class="help">Low blank stock may add time — the team confirms when reviewing your order.</p>
                </section>
            @else
                <section class="builder-step" id="step-qty" aria-labelledby="st-{{ ++$n }}">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Quantity</h2>@if (! empty($product->limits['bulkFrom']))<p>Bulk pricing from {{ $product->limits['bulkFrom'] }}+.</p>@endif</div></div>
                    <div class="row">
                        <div class="qty">
                            <button type="button" wire:click="step(-1)" aria-label="Decrease quantity"><x-icon name="minus" class="icon--sm" /></button>
                            <input type="number" inputmode="numeric" id="b-qty" min="1" max="10000" wire:model.live.debounce.300ms="qty" aria-label="Quantity">
                            <button type="button" wire:click="step(1)" aria-label="Increase quantity"><x-icon name="plus" class="icon--sm" /></button>
                        </div>
                        <span class="small muted">pieces</span>
                    </div>
                </section>
            @endif

            {{-- Print locations + method --}}
            @if ($mode === 'garment')
                <section class="builder-step" aria-labelledby="st-{{ ++$n }}">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Print locations</h2><p>Choose one or more. Each location has its own artwork.</p></div></div>
                    <fieldset><legend class="sr-only">Print locations</legend>
                        <div class="options">
                            @foreach ($c['areas'] ?? [] as $a)
                                @php $price = $methodRule['areaPrices'][$a] ?? null; @endphp
                                <label class="option" wire:key="ar-{{ $product->id }}-{{ $a }}">
                                    <input type="checkbox" wire:model.live="areas" value="{{ $a }}">
                                    <span class="option__box"><span class="option__check" aria-hidden="true"></span>
                                        <span><span class="option__title">{{ $rules['printAreas'][$a]['label'] ?? $a }}</span><span class="option__meta">{{ $rules['printAreas'][$a]['maxSize'] ?? '' }}</span></span>
                                        <span class="option__price">{{ $price !== null ? '+'.money($price).'/pc' : '' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </section>
                <section class="builder-step" aria-labelledby="st-{{ ++$n }}">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Printing method</h2><p>{{ count($c['methods'] ?? []) > 1 ? 'Only methods available for this product are shown.' : 'Available method for this product.' }}</p></div></div>
                    <div class="options" role="radiogroup" aria-label="Printing method">
                        @foreach ($c['methods'] ?? [] as $k)
                            @php $pm = $rules['printMethods'][$k]; @endphp
                            <label class="option"><input type="radio" wire:model.live="method" value="{{ $k }}">
                                <span class="option__box"><span class="option__check" aria-hidden="true"></span>
                                    <span><span class="option__title">{{ $pm['label'] }}</span><span class="option__meta">{{ $pm['description'] }}{{ $pm['minQty'] > 1 ? ' Min '.$pm['minQty'].' pcs.' : '' }}{{ $pm['setupFeePerArea'] ? ' Setup '.money($pm['setupFeePerArea']).' per location.' : '' }}</span></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Artwork --}}
            <section class="builder-step" id="step-art" aria-labelledby="st-{{ ++$n }}">
                <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Artwork</h2><p>Upload a file for each location. PNG with a transparent background works best.</p></div></div>
                @if (! $artAreas)
                    <p class="alert alert--warn"><x-icon name="alert" />Choose at least one print location first.</p>
                @endif
                @foreach ($artAreas as $a)
                    @php $f = $art[$a] ?? null; @endphp
                    <div class="area-art" wire:key="art-{{ $product->id }}-{{ $a }}" @if (in_array($a, $missing, true) && $problems && ! $artworkLater) style="border-color:var(--danger)" @endif>
                        <div class="area-art__head">
                            <strong>{{ $this->areaLabel($a) }}</strong>
                            @if ($f)<span class="badge badge--success"><x-icon name="check" />Added</span>
                            @elseif ($artworkLater)<span class="badge badge--muted">Sending later</span>
                            @else<span class="badge badge--warn">Needed</span>@endif
                        </div>
                        @if (! $f)
                            <div class="dropzone" x-data="{ drag: false }" :class="{ 'is-drag': drag }" @dragover="drag = true" @dragleave="drag = false" @drop="drag = false">
                                <div wire:loading.remove wire:target="uploads.{{ $a }}">
                                    <div class="dropzone__icon"><x-icon name="upload" /></div>
                                    <label for="art-{{ $a }}"><strong>Choose a file</strong> or drag it here</label>
                                    <p class="help mb-0">PNG, JPG, SVG, WEBP, PDF, AI or PSD · up to 25 MB</p>
                                </div>
                                <div class="loading-block" style="padding:12px" wire:loading wire:target="uploads.{{ $a }}"><span class="spinner"></span>Uploading…</div>
                                <input id="art-{{ $a }}" type="file" wire:model="uploads.{{ $a }}" accept="{{ $accept }}" aria-label="Upload {{ $this->areaLabel($a) }}">
                            </div>
                        @else
                            <div class="file-item">
                                <div class="file-item__thumb">@if ($f['preview'] ?? null)<img src="{{ $f['preview'] }}" alt="Preview of {{ $f['fileName'] }}">@else<x-icon name="file" />@endif</div>
                                <div style="min-width:0;flex:1"><div class="file-item__name">{{ $f['fileName'] }}</div><div class="file-item__meta">{{ PrivateFiles::sizeText($f['fileSize'] ?? null) }}{{ ($f['preview'] ?? null) ? '' : ' · preview not available for this file type' }}</div></div>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeArt('{{ $a }}')" aria-label="Remove {{ $f['fileName'] }}"><x-icon name="trash" /></button>
                            </div>
                            @if ($f['preview'] ?? null)
                                <div class="range-row">
                                    <label for="sc-{{ $a }}">Print size</label>
                                    <input id="sc-{{ $a }}" type="range" min="30" max="100" step="5" wire:model.live.debounce.150ms="art.{{ $a }}.scalePct" wire:change="showArea('{{ $a }}')">
                                    <output for="sc-{{ $a }}">{{ $f['scalePct'] ?? 90 }}%</output>
                                </div>
                                <div class="range-row">
                                    <label for="oy-{{ $a }}">Position</label>
                                    <input id="oy-{{ $a }}" type="range" min="0" max="50" step="2" wire:model.live.debounce.150ms="art.{{ $a }}.offsetY" wire:change="showArea('{{ $a }}')" aria-valuetext="{{ $f['offsetY'] ?? 0 }}% from top of print area">
                                    <output for="oy-{{ $a }}">{{ ($f['offsetY'] ?? 0) ? $f['offsetY'].'%' : 'Top' }}</output>
                                </div>
                                <div class="nudge"><button type="button" class="btn btn--ghost btn--sm" wire:click="showArea('{{ $a }}')"><x-icon name="eye" class="icon--sm" />Show on preview</button></div>
                            @else
                                <p class="help mt-1">No preview for this file type — the team will check it and send a proof.</p>
                            @endif
                        @endif
                        @error('uploads.'.$a)<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <label class="check mt-2"><input type="checkbox" wire:model.live="artworkLater"><span>I’ll send artwork later — the MKS team will contact me after I order.</span></label>
                <p class="help mt-1"><x-icon name="lock" class="icon--sm" /> Files are stored privately and only shared with the MKS team.</p>
            </section>

            {{-- Notes --}}
            <section class="builder-step" aria-labelledby="st-{{ ++$n }}">
                <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $n }}</span><div><h2 id="st-{{ $n }}">Notes for the team</h2><p>Optional</p></div></div>
                <div class="field" x-data="{ len: {{ mb_strlen($notes) }} }">
                    <label class="label" for="b-notes">Special instructions <span class="opt">optional</span></label>
                    <textarea class="textarea" id="b-notes" maxlength="800" wire:model.blur="notes" @input="len = $event.target.value.length" placeholder="E.g. print size, colours to match, names and numbers, deadline…"></textarea>
                    <p class="help"><span x-text="len"></span>/800</p>
                </div>
            </section>

            <div class="summary mt-3" id="summary-mobile">@include('livewire.builder.partials.garment-summary')</div>
        </form>
    </div>

    {{-- Mobile bar --}}
    <div class="mobile-bar">
        <div><small>Indicative total</small><strong>{{ $est['valid'] ? money($est['total']) : '—' }}</strong></div>
        <div class="row" style="gap:8px"><a class="btn btn--outline-light btn--sm" href="#summary-mobile">Summary</a><button type="button" class="btn btn--primary btn--sm" wire:click="addToCart">{{ $editingCartId ? 'Update' : 'Add to cart' }}</button></div>
    </div>

    {{-- Added to cart --}}
    @if ($added)
        <div class="modal-backdrop" wire:click.self="closeAdded" @keydown.escape.window="$wire.closeAdded()">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="added-title">
                <div class="modal__head"><h2 id="added-title">Added to your cart</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="closeAdded" aria-label="Close"><x-icon name="x" /></button></div>
                <div class="modal__body">
                    <div class="row" style="flex-wrap:nowrap;align-items:flex-start">
                        <span style="width:84px;flex:none" class="cart-item__img">{!! Mockup::render($added['mockup']) !!}</span>
                        <div>
                            <p class="mb-1"><strong>{{ $added['name'] }}</strong> — {{ plural($added['qty'], 'piece') }}, {{ money($added['total']) }} (indicative).</p>
                            <p class="small mb-1">{{ $added['requiresQuote'] ? 'This item needs a quote, so it will be sent as a quote request from your cart.' : 'Artwork will be checked and a proof sent before printing.' }}</p>
                        </div>
                    </div>
                </div>
                <div class="modal__foot">
                    <button type="button" class="btn btn--sm btn--ghost" wire:click="designAnother">Design another</button>
                    <a class="btn btn--sm btn--primary" href="{{ route('cart') }}">Go to cart</a>
                </div>
            </div>
        </div>
    @endif

    {{-- Save design --}}
    @if ($showSave)
        <div class="modal-backdrop" wire:click.self="$set('showSave', false)" @keydown.escape.window="$wire.set('showSave', false)">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="save-title">
                <div class="modal__head"><h2 id="save-title">{{ $designId ? 'Update saved design' : 'Save this design' }}</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="$set('showSave', false)" aria-label="Close"><x-icon name="x" /></button></div>
                <div class="modal__body">
                    <form wire:submit="saveDesign" novalidate>
                        <div class="field @error('saveName') is-invalid @enderror">
                            <label class="label" for="dz-name">Design name <span class="req">*</span></label>
                            <input class="input" id="dz-name" maxlength="80" wire:model="saveName" autofocus>
                            @error('saveName')<p class="error-msg">{{ $message }}</p>@enderror
                        </div>
                        <p class="help mt-1">Saved designs appear in My account → Saved designs.</p>
                    </form>
                </div>
                <div class="modal__foot">
                    <button type="button" class="btn btn--sm btn--ghost" wire:click="$set('showSave', false)">Cancel</button>
                    <button type="button" class="btn btn--sm btn--primary" wire:click="saveDesign">Save design</button>
                </div>
            </div>
        </div>
    @endif
</div>
