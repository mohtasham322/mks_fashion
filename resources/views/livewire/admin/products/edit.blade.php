@php
    use App\Enums\CatalogStatus;
    use App\Enums\PricingModel;
    use App\Livewire\Admin\Products\Edit;
    use App\Support\Mockup;
    $garment = $p['pricing_model'] === 'garment';
    $custom = $p['purchase_type'] === 'custom';
    $cur = setting('store.currencySymbol', 'Rs');
    $tabKeys = array_keys(Edit::TABS);
@endphp
<div>
    <form wire:submit="save" x-data x-on:submit="window.onbeforeunload = null" novalidate>
        <div class="tabs" role="tablist" aria-label="Product sections"
             x-data @keydown.arrow-right.prevent="$wire.setTab(@js($tabKeys)[(@js($tabKeys).indexOf($wire.tab) + 1) % {{ count($tabKeys) }}]).then(() => document.getElementById('tab-' + $wire.tab)?.focus())"
             @keydown.arrow-left.prevent="$wire.setTab(@js($tabKeys)[(@js($tabKeys).indexOf($wire.tab) + {{ count($tabKeys) - 1 }}) % {{ count($tabKeys) }}]).then(() => document.getElementById('tab-' + $wire.tab)?.focus())">
            @foreach (Edit::TABS as $k => $l)
                <button type="button" class="tab" role="tab" id="tab-{{ $k }}" aria-controls="panel-{{ $k }}" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" tabindex="{{ $tab === $k ? 0 : -1 }}" wire:click="setTab('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>

        <div class="detail">
            <section class="panel" role="tabpanel" id="panel-{{ $tab }}" aria-labelledby="tab-{{ $tab }}">
                <div class="panel__body">
                    @if ($errors->any())
                        <div class="alert alert--danger mb-2" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                            <x-icon name="alert" />
                            <div><strong>Can’t save yet:</strong>
                                <ul class="mb-0">@foreach (collect($errors->getMessages())->map(fn ($m, $k) => [$m[0], $k])->unique(0) as [$msg, $key])<li>{{ $msg }}</li>@endforeach</ul>
                            </div>
                        </div>
                    @endif

                    {{-- ================= General ================= --}}
                    @if ($tab === 'general')
                        <div class="field-row">
                            <div class="field @error('p.name') is-invalid @enderror"><label class="label" for="pe-name">Product name <span class="req">*</span></label><input class="input" id="pe-name" wire:model.blur="p.name">@error('p.name')<p class="error-msg">{{ $message }}</p>@enderror</div>
                            <div class="field @error('p.slug') is-invalid @enderror"><label class="label" for="pe-slug">URL slug</label><input class="input" id="pe-slug" wire:model.blur="p.slug" placeholder="auto from name"><p class="help">/p/{{ $p['slug'] ?: '…' }}</p>@error('p.slug')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        </div>
                        <div class="field-row field-row--3">
                            <div class="field"><label class="label" for="pe-cat">Category</label><select class="select" id="pe-cat" wire:model.live="p.category_id">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                            <div class="field"><label class="label" for="pe-status">Status</label><select class="select" id="pe-status" wire:model.live="p.status">@foreach (CatalogStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></div>
                            <div class="field"><label class="label" for="pe-avail">Availability label</label><select class="select" id="pe-avail" wire:model="p.availability"><option value="">Automatic (from stock)</option><option value="made_to_order">Made to order</option><option value="quote_only">Quote only</option></select></div>
                        </div>
                        <fieldset class="mt-2"><legend class="label mb-1">Purchase path</legend>
                            <div class="options">
                                <label class="option"><input type="radio" name="ptype" value="standard" wire:model.live="p.purchase_type"><span class="option__box"><span class="option__check"></span><span><span class="option__title">Standard product</span><span class="option__meta">Pick variant and add to cart. No artwork.</span></span></span></label>
                                <label class="option"><input type="radio" name="ptype" value="custom" wire:model.live="p.purchase_type"><span class="option__box"><span class="option__check"></span><span><span class="option__title">Custom-print product</span><span class="option__meta">Opens in the design builder; needs artwork approval.</span></span></span></label>
                            </div>
                        </fieldset>
                        <div class="field"><label class="label" for="pe-summary">Short summary</label><input class="input" id="pe-summary" maxlength="160" wire:model.blur="p.summary"></div>
                        <div class="field"><label class="label" for="pe-desc">Description</label><textarea class="textarea" id="pe-desc" wire:model.blur="p.description"></textarea></div>
                        <div class="field-row field-row--3">
                            <div class="field"><label class="label" for="pe-badges">Badges <span class="opt">comma separated</span></label><input class="input" id="pe-badges" wire:model.blur="p.badges"></div>
                            <div class="field @error('p.limits.min') is-invalid @enderror"><label class="label" for="pe-min">Minimum order qty</label><input class="input" type="number" min="1" id="pe-min" wire:model.blur="p.limits.min">@error('p.limits.min')<p class="error-msg">{{ $message }}</p>@enderror</div>
                            <div class="field @error('p.limits.bulkFrom') is-invalid @enderror"><label class="label" for="pe-bulk">Bulk pricing from</label><input class="input" type="number" min="1" id="pe-bulk" wire:model.blur="p.limits.bulkFrom">@error('p.limits.bulkFrom')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        </div>
                        <label class="check mt-2"><input type="checkbox" wire:model="p.featured"><span>Featured product (eligible for homepage)</span></label>
                    @endif

                    {{-- ================= Variants ================= --}}
                    @if ($tab === 'variants')
                        <fieldset><legend class="label mb-1">Pricing model</legend>
                            <div class="options">
                                @foreach (PricingModel::cases() as $m)
                                    <label class="option"><input type="radio" name="pmodel" value="{{ $m->value }}" wire:model.live="p.pricing_model"><span class="option__box"><span class="option__check"></span><span class="option__title">{{ $m->label() }}</span></span></label>
                                @endforeach
                            </div>
                        </fieldset>
                        <fieldset class="mt-3 @error('p.colors') is-invalid @enderror"><legend class="label mb-1">Colours</legend>
                            @if ($p['colors'])
                                <ul class="color-list" aria-label="Colours for this product">
                                    @foreach ($p['colors'] as $ci => $c)
                                        @php $cName = Mockup::colorName($c); @endphp
                                        <li class="color-item" wire:key="col-{{ $c }}">
                                            <span class="color-item__chip" style="background:{{ Mockup::hex($c) }}" aria-hidden="true"></span>
                                            <span class="color-item__name">{{ $cName }}</span>
                                            @if ($ci === 0)
                                                <span class="badge badge--dark">Main</span>
                                            @else
                                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="makeMainColor(@js($c))" title="Make main colour" aria-label="Make {{ $cName }} the main colour"><x-icon name="star" class="icon--sm" /></button>
                                            @endif
                                            <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeColor(@js($c))" title="Remove" aria-label="Remove {{ $cName }}"><x-icon name="x" class="icon--sm" /></button>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="muted small mb-0">No colours yet.</p>
                            @endif

                            @if ($addingColor)
                                <div class="color-add mt-2" wire:key="color-add">
                                    <label class="color-add__picker" title="Pick a colour">
                                        <span class="sr-only">Colour</span>
                                        <input type="color" wire:model="newColor.hex">
                                    </label>
                                    <label class="sr-only" for="nc-name">Colour name</label>
                                    <input class="input input--sm" id="nc-name" maxlength="40" placeholder="Colour name, e.g. Navy" wire:model="newColor.name" wire:keydown.enter.prevent="addColor" x-init="$el.focus()">
                                    <button type="button" class="btn btn--dark btn--sm" wire:click="addColor" wire:loading.attr="disabled" wire:target="addColor">Add</button>
                                    <button type="button" class="btn btn--ghost btn--sm" wire:click="cancelAddColor">Cancel</button>
                                </div>
                                @error('newColor.name')<p class="error-msg">{{ $message }}</p>@enderror
                                @error('newColor.hex')<p class="error-msg">{{ $message }}</p>@enderror
                            @else
                                <button type="button" class="btn btn--outline btn--sm mt-2" wire:click="startAddColor"><x-icon name="plus" class="icon--sm" />Add colour</button>
                            @endif
                            <p class="help">Pick any shade and give it the name customers will see. The main colour is used for mockups and is selected first on the storefront.</p>
                            @error('p.colors')<p class="error-msg">{{ $message }}</p>@enderror
                        </fieldset>
                        @if ($garment)
                            <fieldset class="mt-3 @error('p.sizes') is-invalid @enderror"><legend class="label mb-1">Sizes</legend>
                                <div class="chips">
                                    @foreach ($sizeChoices as $s)
                                        <label class="chip" wire:key="sz-{{ $s }}"><input type="checkbox" value="{{ $s }}" wire:model.live="p.sizes"><span class="chip__box">{{ $s }}</span></label>
                                    @endforeach
                                </div>
                                <div class="input-group mt-2" style="max-width:320px"><label class="sr-only" for="new-size">Add a size</label><input class="input input--sm" id="new-size" wire:model="newSize" wire:keydown.enter.prevent="addSize" placeholder="Add size, e.g. 4XL"><button type="button" class="btn btn--outline btn--sm" wire:click="addSize">Add</button></div>
                                <p class="help">Surcharges for larger sizes are set in <a href="{{ route('admin.pricing') }}">Pricing rules</a>.</p>
                                @error('p.sizes')<p class="error-msg">{{ $message }}</p>@enderror
                            </fieldset>
                        @endif
                        <h3 class="h4 mt-3">Options</h3>
                        <p class="help">Option values can add to the base price (e.g. heavyweight fabric). For option-based products, stock is tracked against the first option.</p>
                        @foreach ($p['options'] as $oi => $o)
                            <div class="card card--flat mt-2" wire:key="opt-{{ $o['id'] ?? $oi }}">
                                <div class="row row--between mb-1">
                                    <div class="field @error('p.options.'.$oi.'.label') is-invalid @enderror" style="flex:1"><label class="label" for="og-{{ $oi }}">Option name</label><input class="input input--sm" id="og-{{ $oi }}" wire:model.blur="p.options.{{ $oi }}.label"></div>
                                    <button type="button" class="btn btn--ghost btn--sm" wire:click="removeOption({{ $oi }})"><x-icon name="trash" class="icon--sm" />Remove option</button>
                                </div>
                                <table class="table edit-table table--compact">
                                    <caption class="sr-only">Values for {{ $o['label'] }}</caption>
                                    <thead><tr><th scope="col">Value</th><th scope="col" style="width:150px">Price +/- ({{ $cur }})</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
                                    <tbody>
                                        @foreach ($o['values'] as $vi => $v)
                                            <tr wire:key="opt-{{ $oi }}-v-{{ $vi }}">
                                                <td><label class="sr-only" for="ov-{{ $oi }}-{{ $vi }}">Value</label><input class="input input--sm @error('p.options.'.$oi.'.values.'.$vi.'.label') is-invalid @enderror" id="ov-{{ $oi }}-{{ $vi }}" wire:model.blur="p.options.{{ $oi }}.values.{{ $vi }}.label"></td>
                                                <td><label class="sr-only" for="od-{{ $oi }}-{{ $vi }}">Price change</label><input class="input input--sm" type="number" step="any" id="od-{{ $oi }}-{{ $vi }}" wire:model.blur="p.options.{{ $oi }}.values.{{ $vi }}.priceDelta"></td>
                                                <td><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeValue({{ $oi }}, {{ $vi }})" aria-label="Remove value"><x-icon name="x" /></button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <button type="button" class="btn btn--ghost btn--sm mt-1" wire:click="addValue({{ $oi }})"><x-icon name="plus" class="icon--sm" />Add value</button>
                            </div>
                        @endforeach
                        <button type="button" class="btn btn--outline btn--sm mt-2" wire:click="addOption"><x-icon name="plus" class="icon--sm" />Add option</button>
                    @endif

                    {{-- ================= Images ================= --}}
                    @if ($tab === 'images')
                        <div class="grid-2">
                            <div>
                                @if ($previewPhoto)
                                    <h3 class="h4">Main image</h3>
                                    <div class="product-preview product-preview--photo" style="max-width:320px"><img src="{{ $previewPhoto }}" alt="Main product image"></div>
                                @else
                                    <h3 class="h4">Generated mockup</h3>
                                    <div class="stage" style="max-width:320px">{!! Mockup::render(Mockup::forProduct($draft)) !!}</div>
                                @endif
                                @if ($p['purchase_type'] === 'standard')
                                    <p class="help mt-1"><strong>Ready to wear:</strong> once you upload product photos, the storefront shows only your photos (the first one is the main image on the product page, cards and search) and hides this mockup. Without uploaded photos the mockup is used.</p>
                                @else
                                    <p class="help mt-1">Custom-print products always show this mockup first, so customers can see the print areas. Photos below are added to the gallery after the mockups.</p>
                                @endif
                            </div>
                            <div>
                                <h3 class="h4">Studio photos</h3>
                                <div class="options" style="grid-template-columns:1fr 1fr">
                                    @foreach (Edit::STUDIO_PHOTOS as $ph)
                                        <label class="option"><input type="checkbox" value="{{ $ph }}" wire:model.live="p.photos"><span class="option__box" style="flex-direction:column"><img src="{{ photo_url($ph) }}" alt="" style="border-radius:8px;aspect-ratio:4/3;object-fit:cover;width:100%" loading="lazy"><span class="small">{{ $ph }}</span></span></label>
                                    @endforeach
                                </div>
                                <h3 class="h4 mt-3">Upload images</h3>
                                <div class="dropzone @error('newUploads.*') is-invalid @enderror">
                                    <label for="pe-up"><strong>Add product images</strong></label>
                                    <p class="help mb-0">Select several at once (front, back, side, details…). JPG, PNG or WEBP up to 5 MB each, up to {{ Edit::MAX_PHOTOS }} images. Images are saved when you save the product.</p>
                                    @if ($photoColorChoices->isNotEmpty())
                                        <p class="help mb-0 mt-1"><strong>Colour photos:</strong> set the colour on each image (e.g. Navy front, Navy back). On the product page, choosing a colour shows that colour’s images plus any set to “All colours”. Tip: name files like <em>navy-front.jpg</em> and the colour is picked automatically.</p>
                                    @endif
                                    <input id="pe-up" type="file" accept="image/jpeg,image/png,image/webp" multiple wire:model="newUploads">
                                    <div wire:loading wire:target="newUploads" class="small muted">Uploading…</div>
                                </div>
                                @error('newUploads.*')<p class="error-msg">{{ $message }}</p>@enderror
                                <div class="file-list">
                                    @foreach ($uploadedPhotos as $n => $path)
                                        <div class="file-item" wire:key="ph-{{ $path }}">
                                            <div class="file-item__thumb"><img src="{{ photo_url($path) }}" alt=""></div>
                                            <div style="min-width:0;flex:1">
                                                <div class="file-item__name">@if ($n === 0)<span class="badge badge--dark">Main</span> @endif{{ basename($path) }}</div>
                                                <label class="sr-only" for="ph-label-{{ $n }}">Angle for image {{ $n + 1 }}</label>
                                                <div class="photo-tags">
                                                    <input id="ph-label-{{ $n }}" class="input input--sm" type="text" list="photo-angles" maxlength="40" placeholder="Angle, e.g. Front" wire:model.blur="photoLabels.{{ Edit::labelKey($path) }}">
                                                    @if ($photoColorChoices->isNotEmpty())
                                                        <label class="sr-only" for="ph-color-{{ $n }}">Colour for image {{ $n + 1 }}</label>
                                                        <select id="ph-color-{{ $n }}" class="select select--sm" wire:model.live="photoColors.{{ Edit::labelKey($path) }}">
                                                            <option value="">All colours</option>
                                                            @foreach ($photoColorChoices as $c)<option value="{{ $c->code }}">{{ $c->name }}</option>@endforeach
                                                        </select>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="row" style="gap:2px;flex:none">
                                                @if ($n > 0)
                                                    <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="makeMainPhoto(@js($path))" aria-label="Make main image" title="Make main image"><x-icon name="star" /></button>
                                                    <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="movePhoto(@js($path), -1)" aria-label="Move earlier" title="Move earlier"><x-icon name="chevron-left" /></button>
                                                @endif
                                                @if ($n < count($uploadedPhotos) - 1)
                                                    <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="movePhoto(@js($path), 1)" aria-label="Move later" title="Move later"><x-icon name="chevron-right" /></button>
                                                @endif
                                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removePhoto(@js($path))" aria-label="Remove image"><x-icon name="trash" /></button>
                                            </div>
                                        </div>
                                    @endforeach
                                    @foreach ($pending as $i => $f)
                                        <div class="file-item" wire:key="pend-{{ $i }}">
                                            <div class="file-item__thumb">@if ($f->isPreviewable())<img src="{{ \App\Http\Controllers\UploadPreviewController::url($f) }}" alt="">@else<x-icon name="file" />@endif</div>
                                            <div style="min-width:0;flex:1">
                                                <div class="file-item__name">@if (! $uploadedPhotos && $i === 0)<span class="badge badge--dark">Main</span> @endif{{ $f->getClientOriginalName() }}</div>
                                                <label class="sr-only" for="pend-label-{{ $i }}">Angle for new image {{ $i + 1 }}</label>
                                                <div class="photo-tags">
                                                    <input id="pend-label-{{ $i }}" class="input input--sm" type="text" list="photo-angles" maxlength="40" placeholder="Angle, e.g. Front" wire:model.blur="pendingLabels.{{ $i }}">
                                                    @if ($photoColorChoices->isNotEmpty())
                                                        <label class="sr-only" for="pend-color-{{ $i }}">Colour for new image {{ $i + 1 }}</label>
                                                        <select id="pend-color-{{ $i }}" class="select select--sm" wire:model.live="pendingColors.{{ $i }}">
                                                            <option value="">All colours</option>
                                                            @foreach ($photoColorChoices as $c)<option value="{{ $c->code }}">{{ $c->name }}</option>@endforeach
                                                        </select>
                                                    @endif
                                                </div>
                                                <div class="file-item__meta">Not saved yet</div>
                                            </div>
                                            <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removePending({{ $i }})" aria-label="Remove image"><x-icon name="trash" /></button>
                                        </div>
                                    @endforeach
                                </div>
                                <datalist id="photo-angles">@foreach (Edit::PHOTO_ANGLES as $a)<option value="{{ $a }}"></option>@endforeach</datalist>
                            </div>
                        </div>
                    @endif

                    {{-- ================= Inventory ================= --}}
                    @if ($tab === 'inventory')
                        <p class="help">{{ $custom ? 'For custom products, track blank garment/material stock.' : 'Units available to sell.' }} Low stock at ≤ {{ $threshold }} (set in Settings). Leave empty for “not tracked”.</p>
                        @php $cls = fn ($k) => ($inv[$k] ?? '') === '' ? '' : ((int) $inv[$k] === 0 ? ' out' : ((int) $inv[$k] <= $threshold ? ' low' : '')); @endphp
                        @if ($variantRows)
                            <div class="bulk-stock">
                                <div class="field mb-0">
                                    <label class="label small" for="bulk-qty">Set stock to</label>
                                    <input class="input input--sm stock-input" id="bulk-qty" type="number" min="0" inputmode="numeric" placeholder="e.g. 20" wire:model="bulkQty" wire:keydown.enter.prevent="applyStock">
                                </div>
                                @if ($garment)
                                    <div class="field mb-0">
                                        <label class="label small" for="bulk-scope">For</label>
                                        <select class="select select--sm" id="bulk-scope" wire:model="bulkScope">
                                            <option value="all">All colours &amp; sizes</option>
                                            <optgroup label="One colour (all sizes)">
                                                @foreach ($p['colors'] as $c)<option value="color:{{ $c }}">{{ Mockup::colorName($c) }}</option>@endforeach
                                            </optgroup>
                                            <optgroup label="One size (all colours)">
                                                @foreach ($p['sizes'] as $s)<option value="size:{{ $s }}">{{ $s }}</option>@endforeach
                                            </optgroup>
                                        </select>
                                    </div>
                                @endif
                                <button type="button" class="btn btn--outline btn--sm" wire:click="applyStock" wire:loading.attr="disabled" wire:target="applyStock">Apply</button>
                            </div>
                            @error('bulkQty')<p class="error-msg">{{ $message }}</p>@enderror
                            <p class="help mt-1 mb-2">Fills the boxes below in one go — you can still change single boxes afterwards. Leave “Set stock to” empty and apply to clear (not tracked).</p>
                        @endif
                        @if ($garment)
                            @if (! $p['colors'] || ! $p['sizes'])
                                <p class="alert alert--warn"><x-icon name="info" />Choose colours and sizes first (Variants tab).</p>
                            @else
                                <div class="table-wrap"><table class="table table--compact">
                                    <caption class="sr-only">Stock by colour and size</caption>
                                    <thead><tr><th scope="col">Colour</th>@foreach ($p['sizes'] as $s)<th scope="col" class="num">{{ $s }}</th>@endforeach</tr></thead>
                                    <tbody>
                                        @foreach ($p['colors'] as $c)
                                            <tr wire:key="inv-{{ $c }}">
                                                <th scope="row"><span class="color-dot" style="background:{{ Mockup::hex($c) }}"></span> {{ Mockup::colorName($c) }}</th>
                                                @foreach ($p['sizes'] as $s)
                                                    <td class="num"><input class="input input--sm stock-input{{ $cls($c.'|'.$s) }}" type="number" min="0" wire:model.live.debounce.400ms="inv.{{ $c }}|{{ $s }}" aria-label="Stock for {{ Mockup::colorName($c) }} {{ $s }}"></td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table></div>
                            @endif
                        @elseif (empty($p['options'][0]))
                            <p class="muted">This product has no options to track stock against.</p>
                        @else
                            @php $opt = $p['options'][0]; @endphp
                            @if (collect($opt['values'])->contains(fn ($v) => empty($v['id'])))
                                <p class="alert alert--info"><x-icon name="info" />Save the product first to track stock for new option values.</p>
                            @endif
                            <div class="table-wrap"><table class="table table--compact">
                                <caption class="sr-only">Stock by {{ $opt['label'] }}</caption>
                                <thead><tr><th scope="col">{{ $opt['label'] }}</th><th scope="col" class="num">Stock</th></tr></thead>
                                <tbody>
                                    @foreach ($variantRows as $key => $label)
                                        <tr wire:key="inv-{{ $key }}"><td>{{ $label }}</td><td class="num"><input class="input input--sm stock-input{{ $cls($key) }}" type="number" min="0" wire:model.live.debounce.400ms="inv.{{ $key }}" aria-label="Stock for {{ $label }}"></td></tr>
                                    @endforeach
                                </tbody>
                            </table></div>
                        @endif
                        @error('inv.*')<p class="error-msg">{{ $message }}</p>@enderror
                    @endif

                    {{-- ================= Pricing ================= --}}
                    @if ($tab === 'pricing')
                        @php
                            $priceIn = (float) ($p['base_price'] ?: 0);
                            $saleIn = ($p['sale_price'] ?? '') !== '' && is_numeric($p['sale_price']) ? (float) $p['sale_price'] : null;
                            $offIn = \App\Models\Product::percentOff($priceIn, $saleIn);
                        @endphp
                        <div class="field-row">
                            <div class="field @error('p.base_price') is-invalid @enderror"><label class="label" for="pe-base">Price per unit ({{ $cur }})</label><input class="input" type="number" min="0" step="any" id="pe-base" wire:model.live.debounce.400ms="p.base_price"><p class="help">Garment price before print for custom products.</p>@error('p.base_price')<p class="error-msg">{{ $message }}</p>@enderror</div>
                            <div class="field @error('p.sale_price') is-invalid @enderror">
                                <label class="label" for="pe-sale">Discounted price ({{ $cur }}) <span class="muted small">optional</span></label>
                                <input class="input" type="number" min="0" step="any" id="pe-sale" placeholder="No discount" wire:model.live.debounce.400ms="p.sale_price">
                                @if ($offIn)
                                    <p class="help"><span class="badge badge--sale">{{ $offIn }}% off</span> Customers see <s>{{ money($priceIn) }}</s> <strong>{{ money($saleIn) }}</strong>.</p>
                                @else
                                    <p class="help">Lower than the price. Customers pay this; the price is shown crossed out with the % off. Leave empty for no discount.</p>
                                @endif
                                @error('p.sale_price')<p class="error-msg">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="field-row">
                            <div class="field"><label class="label" for="pe-tier">Quantity tier set</label><select class="select" id="pe-tier" wire:model.live="p.tier_set"><option value="">None</option>@foreach ($rules['tierSets'] as $k => $ts)<option value="{{ $k }}">{{ $ts['label'] }}</option>@endforeach</select><p class="help">Edit tiers in <a href="{{ route('admin.pricing') }}">Pricing rules</a>.</p></div>
                        </div>
                        <h3 class="h4 mt-3">Price preview</h3>
                        @if ($tierRows)
                            <div class="table-wrap"><table class="table table--compact">
                                <caption class="sr-only">Price per unit by tier</caption>
                                <thead><tr><th scope="col">Quantity</th><th scope="col">Tier</th><th scope="col" class="num">Discount</th><th scope="col" class="num">Unit (incl. first print location)</th></tr></thead>
                                <tbody>@foreach ($tierRows as $r)<tr><td>{{ $r['range'] }}</td><td>{{ $r['label'] }}</td><td class="num">{{ fmt_number($r['discountPct']) }}%</td><td class="num">{{ money($r['unit']) }}</td></tr>@endforeach</tbody>
                            </table></div>
                        @else
                            <p class="muted small">No tier preview for this configuration.</p>
                        @endif
                        <h3 class="h4 mt-3">Specifications</h3>
                        <table class="table edit-table table--compact">
                            <caption class="sr-only">Specifications</caption>
                            <thead><tr><th scope="col">Label</th><th scope="col">Value</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
                            <tbody>
                                @foreach ($p['specs'] as $i => $s)
                                    <tr wire:key="spec-{{ $i }}">
                                        <td><label class="sr-only" for="sp-l-{{ $i }}">Label</label><input class="input input--sm @error('p.specs.'.$i.'.0') is-invalid @enderror" id="sp-l-{{ $i }}" wire:model.blur="p.specs.{{ $i }}.0"></td>
                                        <td><label class="sr-only" for="sp-v-{{ $i }}">Value</label><input class="input input--sm @error('p.specs.'.$i.'.1') is-invalid @enderror" id="sp-v-{{ $i }}" wire:model.blur="p.specs.{{ $i }}.1"></td>
                                        <td><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeSpec({{ $i }})" aria-label="Remove spec"><x-icon name="x" /></button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn btn--ghost btn--sm mt-1" wire:click="addSpec"><x-icon name="plus" class="icon--sm" />Add specification</button>
                    @endif

                    {{-- ================= Customisation ================= --}}
                    @if ($tab === 'custom')
                        @if (! $custom || empty($p['customization']))
                            <div class="alert alert--info"><x-icon name="info" /><span>This is a standard product. Switch the purchase path to “Custom-print product” on the General tab to configure the builder.</span></div>
                        @else
                            <div class="field-row">
                                <div class="field"><label class="label" for="pe-mode">Builder mode</label><select class="select" id="pe-mode" wire:model.live="p.customization.mode">@foreach (Edit::MODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                                <div class="field"><label class="label" for="pe-mock">Mockup</label><select class="select" id="pe-mock" wire:model.live="p.customization.mockup">@foreach (Edit::MOCKUPS as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select></div>
                            </div>
                            @if (($p['customization']['mode'] ?? null) === 'garment')
                                <fieldset class="mt-2 @error('p.customization.areas') is-invalid @enderror"><legend class="label mb-1">Allowed print locations</legend>
                                    <div class="chips">
                                        @foreach ($rules['printAreas'] as $code => $a)
                                            <label class="chip"><input type="checkbox" value="{{ $code }}" wire:model="p.customization.areas"><span class="chip__box">{{ $a['label'] }}</span></label>
                                        @endforeach
                                    </div>
                                    @error('p.customization.areas')<p class="error-msg">{{ $message }}</p>@enderror
                                </fieldset>
                            @endif
                            <fieldset class="mt-2 @error('p.customization.methods') is-invalid @enderror"><legend class="label mb-1">Allowed printing methods</legend>
                                <div class="chips">
                                    @foreach ($rules['printMethods'] as $code => $m)
                                        <label class="chip"><input type="checkbox" value="{{ $code }}" wire:model="p.customization.methods"><span class="chip__box">{{ $m['label'] }}</span></label>
                                    @endforeach
                                </div>
                                @error('p.customization.methods')<p class="error-msg">{{ $message }}</p>@enderror
                            </fieldset>
                            <p class="help mt-2">The builder only shows the locations and methods selected here.@if ($builderUrl) <a href="{{ $builderUrl }}" target="_blank" rel="noopener">Open in builder</a> after saving.@endif</p>
                        @endif
                    @endif
                </div>
            </section>

            <aside>
                <section class="panel">
                    <div class="panel__head"><h2>Preview</h2><x-type-badge :type="$p['purchase_type']" /></div>
                    <div class="panel__body">
                        @if ($previewPhoto)
                            <div class="product-preview product-preview--photo"><img src="{{ $previewPhoto }}" alt="Main product image"></div>
                        @else
                            <div class="product-preview">{!! Mockup::render(Mockup::forProduct($draft)) !!}</div>
                            @if ($p['purchase_type'] === 'standard')
                                <p class="help mt-1 mb-0">Mockup shown until you add product images (<button type="button" class="link-btn" wire:click="setTab('images')">Images tab</button>).</p>
                            @endif
                        @endif
                        <p class="mt-2 mb-0"><strong>{{ $p['name'] ?: 'Untitled product' }}</strong><br><span class="small muted">From {{ money($from) }} · {{ CatalogStatus::tryFrom($p['status'])?->label() }}</span></p>
                    </div>
                </section>
                <div class="panel mt-2">
                    <div class="panel__body">
                        <button type="submit" class="btn btn--primary btn--block" wire:loading.attr="disabled" wire:target="save"><x-icon name="save" /><span wire:loading.remove wire:target="save">Save product</span><span wire:loading wire:target="save">Saving…</span></button>
                        @if ($storefrontUrl)<a class="btn btn--ghost btn--block btn--sm mt-1" href="{{ $storefrontUrl }}" target="_blank" rel="noopener">View on storefront <x-icon name="external" class="icon--sm" /></a>@endif
                        <p class="help mt-1 mb-0" role="status">{{ $dirty ? 'Unsaved changes.' : 'All changes saved.' }}</p>
                    </div>
                </div>
            </aside>
        </div>
    </form>
    @if ($dirty)
        <div x-data x-init="void (window.onbeforeunload = e => { e.preventDefault(); e.returnValue = ''; })" x-on:livewire:navigating.window="window.onbeforeunload = null"></div>
    @else
        <div x-data x-init="window.onbeforeunload = null"></div>
    @endif
</div>
