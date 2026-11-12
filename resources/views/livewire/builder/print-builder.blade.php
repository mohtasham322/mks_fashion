@php
    use App\Services\Pricing\PrintPricingService as PP;
    use App\Support\Mockup;
    use App\Support\PrivateFiles;
    $dimsUnit = $cfg['dimensionUnit'] ?? 'cm';
    $m = $cfg['meter'] ?? [];
    $arr = $m['arrangement'] ?? [];
    $stepTxt = ! empty($m['allowDecimal']) ? 'in steps of '.fmt_qty($m['lengthStep']).' m' : 'whole metres only';
    $individual = $path === 'meter' && $mode === 'individual';
@endphp
<div x-data @builder-problems.window="$nextTick(() => { const b = document.getElementById('builder-problems'); if (b) { b.scrollIntoView({ behavior: 'smooth', block: 'center' }); b.focus({ preventScroll: true }); } })">

    @if ($editingCartId)
        <div class="alert alert--info mt-3"><x-icon name="edit" /><span>You are editing an item in your cart. <a href="{{ route('cart') }}">Back to cart</a></span></div>
    @endif
    @if ($problems)
        <div class="alert alert--danger mt-3" role="alert" tabindex="-1" id="builder-problems"><x-icon name="alert" />
            <div><strong>A few things need attention:</strong><ul class="mb-0">@foreach ($problems as $p)<li>{{ $p }}</li>@endforeach</ul></div>
        </div>
    @endif

    <div class="builder">
        {{-- Preview + summary --}}
        <div class="builder__stage">
            @if ($path === 'transfers')
                @php
                    $first = collect($designs)->first(fn ($d) => ! empty($d['file']['preview'])) ?? ($designs[0] ?? null);
                    $artSrc = $first['file']['preview'] ?? null;
                @endphp
                <div class="stage">
                    {!! Mockup::render(['kind' => 'sheet', 'color' => 'clear', 'art' => $artSrc ? ['main' => ['src' => $artSrc, 'scale' => 0.85]] : null, 'graphic' => $artSrc ? null : 'gang', 'label' => 'Illustrative transfer sheet preview']) !!}
                    <div class="stage__toolbar"><span class="badge badge--dark"><x-icon name="layers" />Prints only</span><span class="badge badge--placeholder" style="background:#fff">Illustrative — not a production file</span></div>
                    <p class="stage__hint">
                        @if ($first && (float) $first['width'] && (float) $first['height'])
                            {{ ($first['name'] ?: 'Design').': '.PP::dimText($first['width'], $first['height'], $first['unit']) }} — preview not to scale
                        @else
                            Upload artwork to preview it
                        @endif
                    </p>
                </div>
            @else
                @php
                    $L = (float) $length;
                    $stripH = max(60, min(300, $L * 110));
                @endphp
                <div class="stage stage--roll">
                    <svg viewBox="0 0 320 {{ $stripH + 90 }}" role="img" aria-label="Illustrative roll preview">
                        <rect x="60" y="28" width="200" height="{{ $stripH }}" fill="#fbfbfb" stroke="#9cc9d4" stroke-width="2"/>
                        @if ($mode === 'gang' && ! empty($gangFile['preview']))
                            <image href="{{ $gangFile['preview'] }}" x="62" y="30" width="196" height="{{ $stripH }}" preserveAspectRatio="xMidYMin meet"/>
                        @elseif ($mode === 'individual')
                            @foreach (collect($designs)->filter(fn ($d) => ! empty($d['file']['preview']))->take(12)->values() as $i => $d)
                                <image href="{{ $d['file']['preview'] }}" x="{{ 70 + ($i % 3) * 62 }}" y="{{ 38 + intdiv($i, 3) * 62 }}" width="54" height="54" opacity=".9"/>
                            @endforeach
                            <rect x="60" y="28" width="200" height="{{ $stripH }}" fill="none" stroke="#fd5e02" stroke-width="2" stroke-dasharray="7 5"/>
                            <text x="160" y="{{ $stripH + 20 }}" text-anchor="middle" font-size="11" fill="#c24a00" font-family="Inter,Arial" font-weight="700">Arrangement by MKS team</text>
                        @endif
                        <path d="M60 14 H260 M60 9 v10 M260 9 v10" stroke="#023341" stroke-width="2"/>
                        <text x="160" y="10" text-anchor="middle" font-size="11" fill="#023341" font-family="Inter,Arial">{{ $roll ? fmt_qty($roll['widthCm']).' cm roll width' : 'roll width' }}</text>
                        <path d="M276 28 V{{ 28 + $stripH }} M271 28 h10 M271 {{ 28 + $stripH }} h10" stroke="#fd5e02" stroke-width="2"/>
                        <text x="290" y="{{ 28 + $stripH / 2 }}" font-size="11" fill="#c24a00" font-family="Inter,Arial" transform="rotate(-90 290 {{ 28 + $stripH / 2 }})" text-anchor="middle">{{ $L ? PP::lengthText($L) : 'length TBC' }}</text>
                    </svg>
                    <div class="stage__toolbar"><span class="badge badge--dark"><x-icon name="ruler" />By the metre</span><span class="badge badge--placeholder" style="background:#fff">Illustrative — not a production file</span></div>
                    <p class="stage__hint">Not to scale. {{ $individual ? 'Final arrangement and length are confirmed by the layout review.' : 'We print your gang sheet at the length you order.' }}</p>
                </div>
            @endif
            <div class="summary" id="pb-summary">@include('livewire.builder.partials.print-summary')</div>
        </div>

        <form wire:submit="addToCart" novalidate aria-label="{{ $path === 'transfers' ? 'Order DTF transfers or print stickers' : 'Order printing by the metre' }}">
            {{-- 1. Material --}}
            <section class="builder-step" aria-labelledby="ps-1">
                <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">1</span><div><h2 id="ps-1">Print material</h2><p>{{ $path === 'meter' ? 'Price per linear metre depends on material and roll width.' : 'Choose what you want printed.' }}</p></div></div>
                <div class="options" role="radiogroup" aria-label="Print material">
                    @foreach ($materials as $mm)
                        <label class="option"><input type="radio" wire:model.live="material" value="{{ $mm['id'] }}">
                            <span class="option__box"><span class="option__check" aria-hidden="true"></span>
                                <span><span class="option__title">{{ $mm['label'] }}</span><span class="option__meta">{{ $mm['note'] }}</span>
                                    <span class="option__meta">@if ($mm['adhesive'])<strong>Self-adhesive print sticker</strong>@else Heat-applied transfer — not a sticker @endif</span></span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            @if ($path === 'transfers')
                {{-- 2. Designs --}}
                <section class="builder-step" id="pb-step-designs" aria-labelledby="ps-2">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">2</span><div><h2 id="ps-2">Designs &amp; quantities</h2><p>Each design has its own size and quantity, and becomes its own cart line.</p></div></div>
                    <p class="unit-note"><x-icon name="ruler" class="icon--sm" /> Sizes are in <strong>{{ $dimsUnit === 'cm' ? 'centimetres (cm)' : 'inches (in)' }}</strong>. Quantities are in <strong>pieces</strong> per design.</p>
                    @foreach ($designs as $i => $d)
                        @php $e = $lines[$d['uid']] ?? null; @endphp
                        <article class="design-card" wire:key="dc-{{ $d['uid'] }}" aria-labelledby="dt-{{ $d['uid'] }}">
                            <div class="design-card__head">
                                <h3 id="dt-{{ $d['uid'] }}" class="h4 mb-0">Design {{ $i + 1 }}{{ $d['name'] ? ' · '.$d['name'] : '' }}</h3>
                                @if (count($designs) > 1)<button type="button" class="btn btn--ghost btn--sm" wire:click="removeDesign('{{ $d['uid'] }}')"><x-icon name="trash" class="icon--sm" />Remove</button>@endif
                            </div>
                            @include('livewire.builder.partials.file-box', ['key' => $d['uid'], 'file' => $d['file'], 'label' => 'Upload artwork for this design'])
                            <div class="field-row mt-2">
                                <div class="field"><label class="label" for="n-{{ $d['uid'] }}">Design name <span class="req">*</span></label><input class="input" id="n-{{ $d['uid'] }}" maxlength="60" wire:model.live.debounce.400ms="designs.{{ $i }}.name" placeholder="e.g. Chest logo"></div>
                                <div class="field"><label class="label" for="r-{{ $d['uid'] }}">Reference number <span class="opt">optional</span></label><input class="input" id="r-{{ $d['uid'] }}" maxlength="30" wire:model.blur="designs.{{ $i }}.ref" placeholder="Your style / PO number"></div>
                            </div>
                            @include('livewire.builder.partials.size-fields', ['i' => $i, 'd' => $d, 'qtyLabel' => 'Quantity (pcs)'])
                            <div class="design-card__price">
                                @if (! $e || ! $e['valid'])
                                    <p class="small muted mb-0">{{ $e['errors'][0] ?? '' }}</p>
                                @elseif ($e['layoutReview'])
                                    <div class="alert alert--warn"><x-icon name="clipboard" /><span><strong>Layout review required.</strong> {{ str_replace('Layout review required — ', '', $e['quoteReasons'][0] ?? '') }} This design will be sent as a quote request.</span></div>
                                @else
                                    <div class="row row--between small"><span><x-icon name="ruler" class="icon--sm" /> Size band <strong>{{ $e['band']['label'] }}</strong> (up to {{ PP::dimText($e['band']['maxW'], $e['band']['maxH'], 'cm') }})</span><span>Unit price <strong>{{ money($e['gross'] / max(1, $e['qty'])) }}</strong> / pc</span></div>
                                    @if ($e['tierDiscount'])
                                        <div class="row row--between small"><span>Quantity discount — {{ $e['tier']['label'] }} ({{ fmt_qty($e['tier']['discountPct']) }}%)</span><span class="text-success">−{{ money($e['tierDiscount']) }}</span></div>
                                    @endif
                                    <div class="row row--between"><span class="small">{{ fmt_number($e['qty']) }} pcs · {{ money($e['unitAvg']) }} avg / pc</span><strong>Subtotal {{ money($e['total']) }}</strong></div>
                                    @if ($e['nextTier'])<p class="small muted mb-0">Add {{ fmt_qty($e['nextTier']['needed']) }} more of this design for {{ fmt_qty($e['nextTier']['discountPct']) }}% off.</p>@endif
                                    @if ($e['requiresQuote'])<p class="small mb-0"><x-icon name="clipboard" class="icon--sm" /> {{ implode(' ', $e['quoteReasons']) }}</p>@endif
                                @endif
                            </div>
                        </article>
                    @endforeach
                    <button type="button" class="btn btn--outline btn--sm mt-2" wire:click="addDesign"><x-icon name="plus" class="icon--sm" />Add another design</button>
                    <details class="faq mt-2"><summary>Size bands &amp; per-piece prices <x-icon name="plus" /></summary>
                        <div class="faq__body">
                            <div class="table-wrap"><table class="table table--compact"><caption class="sr-only">Size bands</caption>
                                <thead><tr><th scope="col">Band</th><th scope="col">Fits up to</th><th scope="col" class="num">Per piece</th></tr></thead>
                                <tbody>@foreach ($cfg['transfers']['sizeBands'] ?? [] as $b)<tr><td>{{ $b['label'] }}</td><td>{{ PP::dimText($b['maxW'], $b['maxH'], 'cm') }}</td><td class="num"><span class="ph">{{ money($b['price']) }}</span></td></tr>@endforeach</tbody>
                            </table></div>
                            <p class="help mt-1 mb-0">Designs fit a band in either orientation. Larger designs need a layout review. Quantity discounts apply per design.</p>
                        </div>
                    </details>
                </section>
                @php $notesStep = 3; @endphp
            @else
                {{-- 2. Roll width --}}
                <section class="builder-step" aria-labelledby="ps-2">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">2</span><div><h2 id="ps-2">Roll width</h2><p>Configured by MKS — your gang sheet must be no wider than this.</p></div></div>
                    <div class="options" role="radiogroup" aria-label="Roll width">
                        @foreach ($rolls as $r)
                            @php $ppm = $pp->pricePerMeter($material, $r['id']); @endphp
                            <label class="option"><input type="radio" wire:model.live="rollWidth" value="{{ $r['id'] }}" @disabled($ppm === null)>
                                <span class="option__box"><span class="option__check" aria-hidden="true"></span>
                                    <span><span class="option__title">{{ $r['label'] }} — {{ PP::widthText($r['widthCm']) }}</span>
                                        <span class="option__meta">@if ($ppm === null) Not available for this material @else<strong><span class="ph">{{ money($ppm) }}</span> per linear m</strong> · printable width {{ fmt_qty($r['widthCm']) }} cm @endif</span></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <figure class="lm-diagram" aria-labelledby="lm-cap">
                        <svg viewBox="0 0 320 150" role="img" aria-label="Diagram: a linear metre is one metre of roll length at the roll width">
                            <rect x="20" y="20" width="260" height="90" fill="#fff6ea" stroke="#023341" stroke-width="2"/><rect x="20" y="20" width="130" height="90" fill="#ffe3d1" stroke="#fd5e02" stroke-width="2" stroke-dasharray="6 4"/>
                            <path d="M20 125 H150" stroke="#fd5e02" stroke-width="2"/><path d="M20 120 v10 M150 120 v10" stroke="#fd5e02" stroke-width="2"/><text x="85" y="142" text-anchor="middle" font-size="12" font-family="Inter,Arial" fill="#c24a00" font-weight="700">1 linear m (length)</text>
                            <path d="M300 20 V110" stroke="#023341" stroke-width="2"/><path d="M295 20 h10 M295 110 h10" stroke="#023341" stroke-width="2"/><text x="292" y="70" text-anchor="end" font-size="11" font-family="Inter,Arial" fill="#023341" transform="rotate(-90 292 70)">roll width</text>
                            <text x="85" y="70" text-anchor="middle" font-size="12" font-family="Inter,Arial" fill="#023341">you pay for this</text><text x="215" y="70" text-anchor="middle" font-size="11" font-family="Inter,Arial" fill="#5d686e">roll continues →</text>
                        </svg>
                        <figcaption id="lm-cap" class="small">A <strong>linear metre</strong> is 1 metre of roll <strong>length</strong> at the roll width you choose. It is not a square metre — the width is fixed by the roll.</figcaption>
                    </figure>
                </section>

                {{-- 3. Artwork --}}
                <section class="builder-step" id="pb-step-art" aria-labelledby="ps-3">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">3</span><div><h2 id="ps-3">Artwork</h2><p>Send a ready gang sheet, or individual designs for our team to arrange.</p></div></div>
                    <div class="seg seg--block mb-2" role="group" aria-label="Artwork type">
                        <button type="button" wire:click="setMode('gang')" aria-pressed="{{ $mode === 'gang' ? 'true' : 'false' }}"><x-icon name="file" class="icon--sm" /> Prepared gang sheet</button>
                        <button type="button" wire:click="setMode('individual')" aria-pressed="{{ $mode === 'individual' ? 'true' : 'false' }}"><x-icon name="layers" class="icon--sm" /> Individual designs</button>
                    </div>

                    @if ($mode === 'gang')
                        <p class="unit-note"><x-icon name="info" class="icon--sm" /> Prepare your gang sheet at <strong>{{ $roll ? fmt_qty($roll['widthCm']).' cm wide' : 'the roll width' }}</strong> and as long as the length you order. We print the length you specify — we don’t work it out from your file.</p>
                        @include('livewire.builder.partials.file-box', ['key' => 'gang', 'file' => $gangFile, 'label' => 'Upload your gang sheet'])
                        @include('livewire.builder.partials.length-field', ['label' => 'Length to print', 'required' => true])
                        @if (! empty($arr['enabled']))
                            <label class="check mt-2"><input type="checkbox" wire:model.live="arrangement"><span>Check &amp; adjust my gang sheet — {{ $arr['label'] }} (<span class="ph">+{{ money($arr['flatFee']) }}</span>). <span class="muted">Adds a layout review before pricing is final.</span></span></label>
                        @endif
                    @else
                        <div class="alert alert--warn mb-2"><x-icon name="clipboard" /><div><strong>Layout review required.</strong> Our team arranges your designs on the roll and confirms the length before the price is final. We don’t estimate how many designs fit from your files — this order is sent as a quote request.</div></div>
                        <p class="unit-note"><x-icon name="ruler" class="icon--sm" /> Sizes in <strong>{{ $dimsUnit === 'cm' ? 'cm' : 'inches' }}</strong>; copies are how many times each design is printed.</p>
                        @foreach ($designs as $i => $d)
                            <article class="design-card" wire:key="dm-{{ $d['uid'] }}" aria-labelledby="dm-{{ $d['uid'] }}-t">
                                <div class="design-card__head">
                                    <h3 id="dm-{{ $d['uid'] }}-t" class="h4 mb-0">Design {{ $i + 1 }}{{ $d['name'] ? ' · '.$d['name'] : '' }}</h3>
                                    @if (count($designs) > 1)<button type="button" class="btn btn--ghost btn--sm" wire:click="removeDesign('{{ $d['uid'] }}')"><x-icon name="trash" class="icon--sm" />Remove</button>@endif
                                </div>
                                @include('livewire.builder.partials.file-box', ['key' => $d['uid'], 'file' => $d['file'], 'label' => 'Upload this design'])
                                <div class="field mt-2"><label class="label" for="n-{{ $d['uid'] }}">Design name <span class="req">*</span></label><input class="input" id="n-{{ $d['uid'] }}" maxlength="60" wire:model.live.debounce.400ms="designs.{{ $i }}.name"></div>
                                @include('livewire.builder.partials.size-fields', ['i' => $i, 'd' => $d, 'qtyLabel' => 'Copies'])
                            </article>
                        @endforeach
                        <button type="button" class="btn btn--outline btn--sm mt-2" wire:click="addDesign"><x-icon name="plus" class="icon--sm" />Add another design</button>
                        @if (! empty($arr['enabled']))
                            <label class="check mt-3"><input type="checkbox" wire:model.live="arrangement"><span>{{ $arr['label'] }} (<span class="ph">{{ money($arr['flatFee']) }} + {{ money($arr['perDesignFee']) }} per design</span>)</span></label>
                        @endif
                        @include('livewire.builder.partials.length-field', ['label' => 'Your estimated length', 'required' => false])
                    @endif
                </section>
                @php $notesStep = 4; @endphp
            @endif

            {{-- Notes --}}
            <section class="builder-step" aria-labelledby="ps-{{ $notesStep }}">
                <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">{{ $notesStep }}</span><div><h2 id="ps-{{ $notesStep }}">Special instructions</h2><p>Optional</p></div></div>
                <div class="field"><label class="label" for="pb-notes">Notes for the team <span class="opt">optional</span></label><textarea class="textarea" id="pb-notes" maxlength="800" wire:model.blur="notes" placeholder="{{ $path === 'transfers' ? 'E.g. mirror the print, colour matching, packing by design…' : 'E.g. mirror the print, cut lines, deadline…' }}"></textarea></div>
                <p class="help mt-1"><x-icon name="lock" class="icon--sm" /> Files are stored privately and only shared with the MKS team.</p>
            </section>

            <div class="summary mt-3" id="pb-summary-m">@include('livewire.builder.partials.print-summary')</div>
        </form>
    </div>

    <div class="mobile-bar">
        <div><small>Indicative total</small><strong>{{ ! $allValid ? '—' : ($path === 'meter' && $anyReview ? 'Quote' : (($total || ! $anyReview) ? money($total) : 'Quote')) }}</strong></div>
        <a class="btn btn--primary btn--sm" href="#pb-summary-m">Review &amp; continue</a>
    </div>

    {{-- Added to cart --}}
    @if ($added)
        <div class="modal-backdrop" wire:click.self="closeAdded" @keydown.escape.window="$wire.closeAdded()">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="pb-added">
                <div class="modal__head"><h2 id="pb-added">Added to your cart</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="closeAdded" aria-label="Close"><x-icon name="x" /></button></div>
                <div class="modal__body">
                    <ul class="info-list">
                        @foreach ($added as $a)
                            <li><x-icon :name="$a['requiresQuote'] ? 'clipboard' : 'check'" /><span><strong>{{ $a['title'] }}</strong> — {{ $a['qty'] }}, {{ $a['requiresQuote'] ? 'needs a quote / layout review' : money($a['total']).' (indicative)' }}</span></li>
                        @endforeach
                    </ul>
                    <p class="small">{{ collect($added)->contains('requiresQuote', true) ? 'Items that need a quote stay in the “Needs a quote” part of your cart until a quote is accepted.' : 'Artwork is checked and a proof sent before printing. No garments are included.' }}</p>
                </div>
                <div class="modal__foot">
                    <a class="btn btn--sm btn--ghost" href="{{ route('customize', ['path' => $path]) }}">Order more prints</a>
                    <a class="btn btn--sm btn--primary" href="{{ route('cart') }}">Go to cart</a>
                </div>
            </div>
        </div>
    @endif

    {{-- Request a quote / layout review --}}
    @if ($showQuote)
        <div class="modal-backdrop" wire:click.self="closeQuote" @keydown.escape.window="$wire.closeQuote()">
            <div class="modal modal--lg" role="dialog" aria-modal="true" aria-labelledby="pb-rq">
                <div class="modal__head"><h2 id="pb-rq">{{ $sentQuote ? ($individual || $arrangement ? 'Layout review requested' : 'Quote request received') : ($individual || $arrangement ? 'Request layout review & quote' : 'Request a quote') }}</h2>
                    <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="closeQuote" aria-label="Close"><x-icon name="x" /></button></div>
                @if ($sentQuote)
                    <div class="modal__body"><div class="confirm-hero" style="padding:8px">
                        <div class="confirm-hero__icon"><x-icon name="check" /></div>
                        <p>Your reference is</p><p><span class="ref-code">{{ $sentQuote }}</span></p>
                        <p class="small">{{ $individual || $arrangement ? 'The team will arrange your designs, confirm the length and send a quote.' : 'The team will review your request and send a quote.' }} Follow it in your account.</p>
                    </div></div>
                    <div class="modal__foot">
                        <a class="btn btn--sm btn--ghost" href="{{ route('customize', ['path' => $path]) }}">Start a new order</a>
                        @auth<a class="btn btn--sm btn--primary" href="{{ route('account.quotes') }}">View my quotes</a>@endauth
                    </div>
                @else
                    <div class="modal__body">
                        <form wire:submit="submitQuote" novalidate>
                            <div class="alert alert--info mb-2"><x-icon name="info" /><span>{{ $individual || $arrangement ? 'Our team arranges your designs at the selected roll width, confirms the length in linear metres and sends you a quote. Nothing is charged.' : 'Your designs, sizes, quantities and artwork are sent with the request. Nothing is charged.' }}</span></div>
                            @include('livewire.partials.quote-contact-fields')
                        </form>
                    </div>
                    <div class="modal__foot">
                        <button type="button" class="btn btn--sm btn--ghost" wire:click="closeQuote">Cancel</button>
                        <button type="button" class="btn btn--sm btn--primary" wire:click="submitQuote" wire:loading.attr="disabled" wire:target="submitQuote">{{ $individual || $arrangement ? 'Send for layout review' : 'Send quote request' }}</button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
