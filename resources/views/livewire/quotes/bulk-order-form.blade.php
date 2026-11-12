@php use App\Support\LineFormatter as LF; use App\Support\Mockup; use App\Support\PrivateFiles; @endphp
<div x-data @quote-sent.window="window.scrollTo({ top: 0, behavior: 'smooth' })">
    @if ($sent && $sentQuote)
        <div class="section">
            <div class="card card--pad-lg confirm-hero" style="max-width:760px;margin:0 auto" tabindex="-1" x-init="$el.focus()">
                <div class="confirm-hero__icon"><x-icon name="check" /></div>
                <h2>Quote request received</h2>
                <p class="muted">Thanks, {{ $sent['firstName'] }}. Your reference is</p>
                <p><span class="ref-code">{{ $sentQuote->number }}</span></p>
                <div class="table-wrap mt-3" style="text-align:left">
                    <table class="table"><caption class="sr-only">Requested items</caption>
                        <thead><tr><th scope="col">Item</th><th scope="col" class="num">Qty</th></tr></thead>
                        <tbody>
                            @foreach ($sentQuote->items as $i)
                                <tr><td><strong>{{ $i->name }}</strong>@if ($i->product)<br><span class="small muted">{{ LF::summary($i) }}{{ ! empty($i->config['sizes']) ? ' · '.LF::sizesText($i->config['sizes']) : '' }}</span>@endif</td><td class="num">{{ fmt_qty($i->qty) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <h3 class="mt-4">What happens next</h3>
                <ol class="steps mt-2" style="list-style:none;padding:0;text-align:left">
                    @foreach (['We review your request and artwork.', 'You receive a quote with pricing and a timeframe.', 'Accept the quote and we send artwork proofs.', 'Approved proofs go to production.'] as $n => $s)
                        <li class="card card--flat"><div class="step__num" style="font-family:var(--font-head);font-weight:800;color:var(--orange);font-size:1.6rem">0{{ $n + 1 }}</div><p class="mb-0 small">{{ $s }}</p></li>
                    @endforeach
                </ol>
                <div class="row mt-4" style="justify-content:center">
                    @auth
                        <a class="btn btn--dark" href="{{ route('account.quotes') }}">View my quotes</a>
                    @else
                        <a class="btn btn--dark" href="{{ route('password.request') }}">Set a password to follow this quote</a>
                    @endauth
                    <a class="btn btn--outline" href="{{ route('shop') }}">Continue browsing</a>
                </div>
            </div>
        </div>
    @else
        <div class="cart-layout">
            <form wire:submit="submit" novalidate aria-label="Quote request">
                <div class="proto-note mb-2"><x-icon name="layers" /><span><strong>Need prints only, without garments?</strong> Use <a href="{{ route('customize', ['path' => 'transfers']) }}">DTF transfers / print stickers by quantity</a> or <a href="{{ route('customize', ['path' => 'meter']) }}">printing by the metre</a> — both let you request a quote or layout review.</span></div>
                @if ($prefillNote)<div class="alert alert--info mb-2"><x-icon name="{{ $source === 'cart' ? 'cart' : 'save' }}" /><span>{{ $prefillNote }}</span></div>@endif
                @include('partials.form-errors')

                {{-- 1. Products & quantities --}}
                <section class="builder-step" aria-labelledby="q-items-title">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">1</span><div><h2 id="q-items-title">Products &amp; quantities</h2><p>Add one line per product. Mix sizes within a line.</p></div></div>
                    @foreach ($items as $idx => $it)
                        @php $p = $this->productFor($it); $est = $estimates[$it['uid']] ?? null; @endphp
                        <div class="card card--flat mt-2" wire:key="li-{{ $it['uid'] }}">
                            <div class="row row--between mb-1">
                                <h3 class="h4 mb-0 row" style="gap:10px">
                                    @if ($p)<span style="width:40px;height:40px;display:block">{!! Mockup::render(Mockup::forProduct($p, $it['color'])) !!}</span>@endif
                                    Item {{ $idx + 1 }}{{ $p ? ' · '.$p->name : '' }}
                                </h3>
                                @if (count($items) > 1)<button type="button" class="btn btn--ghost btn--sm" wire:click="removeItem('{{ $it['uid'] }}')"><x-icon name="trash" class="icon--sm" />Remove</button>@endif
                            </div>

                            <div class="field @error('items.'.$idx.'.productId') is-invalid @enderror">
                                <label class="label" for="pi-{{ $it['uid'] }}">Product <span class="req">*</span></label>
                                <select class="select" id="pi-{{ $it['uid'] }}" wire:model.live="items.{{ $idx }}.productId">
                                    <option value="">Choose a product…</option>
                                    @foreach ($groups as $g => $list)
                                        <optgroup label="{{ $g }}">@foreach ($list as $gp)<option value="{{ $gp->id }}">{{ $gp->name }}</option>@endforeach</optgroup>
                                    @endforeach
                                    <option value="other">Something else / not listed</option>
                                </select>
                            </div>

                            @if ($it['productId'] === 'other')
                                <div class="field @error('items.'.$idx.'.other') is-invalid @enderror"><label class="label" for="po-{{ $it['uid'] }}">Describe the product <span class="req">*</span></label><textarea class="textarea" id="po-{{ $it['uid'] }}" wire:model.blur="items.{{ $idx }}.other" placeholder="Product type, material, size…"></textarea></div>
                                <div class="field @error('items.'.$idx.'.qty') is-invalid @enderror"><label class="label" for="pq-{{ $it['uid'] }}">Quantity <span class="req">*</span></label><input class="input" style="max-width:160px" type="number" min="1" id="pq-{{ $it['uid'] }}" wire:model.live.debounce.400ms="items.{{ $idx }}.qty"></div>
                            @endif

                            @if ($p)
                                @if ($p->colors->count() > 1)
                                    <div class="field"><label class="label" for="pc-{{ $it['uid'] }}">Colour</label>
                                        <select class="select" id="pc-{{ $it['uid'] }}" wire:model.live="items.{{ $idx }}.color">@foreach ($p->colors as $c)<option value="{{ $c->code }}">{{ $c->name }}</option>@endforeach</select>
                                        <p class="help">Need several colours? Add another line for each colour.</p></div>
                                @endif
                                @foreach ($p->options ?? [] as $o)
                                    <div class="field"><label class="label" for="pop-{{ $it['uid'] }}{{ $o['id'] }}">{{ $o['label'] }}</label>
                                        <select class="select" id="pop-{{ $it['uid'] }}{{ $o['id'] }}" wire:model.live="items.{{ $idx }}.options.{{ $o['id'] }}">@foreach ($o['values'] as $v)<option value="{{ $v['id'] }}">{{ $v['label'] }}</option>@endforeach</select></div>
                                @endforeach

                                @if ($p->pricing_model?->value === 'garment')
                                    <fieldset class="mt-2 @error('items.'.$idx.'.qty') is-invalid @enderror"><legend class="label mb-1">Quantity by size <span class="req">*</span></legend>
                                        <div class="size-grid">
                                            @foreach ($p->sizes ?? [] as $s)
                                                <div class="size-cell {{ ((int) ($it['sizes'][$s] ?? 0)) > 0 ? 'has-qty' : '' }}"><label for="ps-{{ $it['uid'] }}{{ $s }}">{{ $s }}</label><input id="ps-{{ $it['uid'] }}{{ $s }}" type="number" min="0" inputmode="numeric" wire:model.live.debounce.400ms="items.{{ $idx }}.sizes.{{ $s }}" placeholder="0"></div>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @else
                                    <div class="field @error('items.'.$idx.'.qty') is-invalid @enderror"><label class="label" for="pq-{{ $it['uid'] }}">Quantity <span class="req">*</span></label><input class="input" style="max-width:160px" type="number" min="1" id="pq-{{ $it['uid'] }}" wire:model.live.debounce.400ms="items.{{ $idx }}.qty"></div>
                                @endif

                                @if ($p->customizationMode() === 'garment')
                                    <fieldset class="mt-2 @error('items.'.$idx.'.areas') is-invalid @enderror"><legend class="label mb-1">Print locations</legend>
                                        <div class="chips">@foreach ($p->customization['areas'] as $a)<label class="chip"><input type="checkbox" wire:model.live="items.{{ $idx }}.areas" value="{{ $a }}"><span class="chip__box">{{ $rules['printAreas'][$a]['label'] ?? $a }}</span></label>@endforeach</div>
                                    </fieldset>
                                    <div class="field"><label class="label" for="pmt-{{ $it['uid'] }}">Printing method</label>
                                        <select class="select" id="pmt-{{ $it['uid'] }}" wire:model.live="items.{{ $idx }}.method">
                                            @foreach ($p->customization['methods'] as $mm)<option value="{{ $mm }}">{{ $rules['printMethods'][$mm]['label'] ?? $mm }}</option>@endforeach
                                            <option value="advise">Not sure — please advise</option>
                                        </select></div>
                                @endif
                            @endif

                            <p class="small muted mt-2 mb-0">
                                @if ($est && $est['valid'])
                                    {{ plural($est['qty'], 'piece') }} · indicative {{ money($est['total']) }}{{ $est['requiresQuote'] ? ' · large order, priced by quote' : '' }}
                                @elseif ($est)
                                    {{ $est['errors'][0] ?? '' }}
                                @endif
                            </p>
                        </div>
                    @endforeach
                    <button type="button" class="btn btn--outline btn--sm mt-2" wire:click="addItem"><x-icon name="plus" class="icon--sm" />Add another product</button>
                </section>

                {{-- 2. Artwork --}}
                <section class="builder-step" aria-labelledby="q-art-title">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">2</span><div><h2 id="q-art-title">Artwork</h2><p>Logos, designs or reference images. Optional — you can send files later.</p></div></div>
                    @if (count($files) < \App\Livewire\Quotes\BulkOrderForm::MAX_FILES)
                        <div class="dropzone">
                            <div wire:loading.remove wire:target="newFiles">
                                <div class="dropzone__icon"><x-icon name="upload" /></div>
                                <label for="q-files"><strong>Choose files</strong> or drag them here</label>
                                <p class="help mb-0">PNG, JPG, SVG, WEBP, PDF, AI or PSD · up to 25 MB each · max {{ \App\Livewire\Quotes\BulkOrderForm::MAX_FILES }} files</p>
                            </div>
                            <div class="loading-block" style="padding:12px" wire:loading wire:target="newFiles"><span class="spinner"></span>Uploading…</div>
                            <input id="q-files" type="file" multiple wire:model="newFiles" accept=".png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf">
                        </div>
                    @endif
                    <div class="file-list" aria-live="polite">
                        @foreach ($files as $i => $f)
                            <div class="file-item" wire:key="qf-{{ $i }}-{{ $f['path'] ?? $f['fileName'] }}">
                                <div class="file-item__thumb">@if (! empty($f['preview']))<img src="{{ $f['preview'] }}" alt="Preview of {{ $f['fileName'] }}">@else<x-icon name="file" />@endif</div>
                                <div style="min-width:0;flex:1"><div class="file-item__name">{{ $f['fileName'] }}</div><div class="file-item__meta">{{ PrivateFiles::sizeText($f['fileSize'] ?? null) }}</div></div>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeFile({{ $i }})" aria-label="Remove {{ $f['fileName'] }}"><x-icon name="trash" /></button>
                            </div>
                        @endforeach
                    </div>
                    @error('newFiles')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                </section>

                {{-- 3. Deadline & instructions --}}
                <section class="builder-step" aria-labelledby="q-when-title">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">3</span><div><h2 id="q-when-title">Deadline &amp; instructions</h2></div></div>
                    <div class="field-row">
                        <div class="field @error('deadline') is-invalid @enderror"><label class="label" for="q-deadline">Needed by <span class="req">*</span></label><input class="input" type="date" id="q-deadline" wire:model="deadline" min="{{ now()->addDays(2)->toDateString() }}"><p class="help">A requested date — the team will confirm what’s possible.</p>@error('deadline')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field" style="justify-content:center"><label class="check mt-2"><input type="checkbox" wire:model="flexible"><span>My date is flexible</span></label></div>
                    </div>
                    <div class="field"><label class="label" for="q-instructions">Special instructions <span class="opt">optional</span></label><textarea class="textarea" id="q-instructions" maxlength="1500" wire:model.blur="instructions" placeholder="E.g. names and numbers, colour matching, packaging, delivery to multiple addresses…"></textarea></div>
                </section>

                {{-- 4. Contact --}}
                <section class="builder-step" aria-labelledby="q-contact-title">
                    <div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">4</span><div><h2 id="q-contact-title">Your contact details</h2><p>We’ll use these to send your quote.</p></div></div>
                    <div class="field-row">
                        <div class="field @error('name') is-invalid @enderror"><label class="label" for="q-name">Full name <span class="req">*</span></label><input class="input" id="q-name" wire:model="name" autocomplete="name"></div>
                        <div class="field"><label class="label" for="q-company">Company / team <span class="opt">optional</span></label><input class="input" id="q-company" wire:model="company" autocomplete="organization"></div>
                    </div>
                    <div class="field-row">
                        <div class="field @error('email') is-invalid @enderror"><label class="label" for="q-email">Email <span class="req">*</span></label><input class="input" id="q-email" type="email" wire:model="email" autocomplete="email" inputmode="email"></div>
                        <div class="field @error('phone') is-invalid @enderror"><label class="label" for="q-phone">Phone / WhatsApp <span class="req">*</span></label><input class="input" id="q-phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel"></div>
                    </div>
                    <div class="field-row">
                        <div class="field @error('city') is-invalid @enderror"><label class="label" for="q-city">City <span class="req">*</span></label><input class="input" id="q-city" wire:model="city" autocomplete="address-level2"></div>
                        <fieldset class="field"><legend class="label">Preferred contact</legend><div class="row mt-1">
                            <label class="check"><input type="radio" wire:model="preferred" value="whatsapp"><span>WhatsApp</span></label>
                            <label class="check"><input type="radio" wire:model="preferred" value="phone"><span>Phone</span></label>
                            <label class="check"><input type="radio" wire:model="preferred" value="email"><span>Email</span></label>
                        </div></fieldset>
                    </div>
                    <div class="field @error('consent') is-invalid @enderror"><label class="check"><input type="checkbox" wire:model="consent"><span>I agree that MKS Fashion may contact me about this request. <span class="req">*</span></span></label></div>
                </section>
            </form>

            <aside aria-label="Quote summary">
                <div class="summary">
                    <h2 class="card__title">Request summary</h2>
                    @foreach ($items as $i => $it)
                        @php $p = $this->productFor($it); $est = $estimates[$it['uid']] ?? null; $q = $est ? $est['qty'] : (int) $it['qty']; @endphp
                        <div class="summary-line"><span>{{ $i + 1 }}. {{ $p ? $p->name : ($it['productId'] === 'other' ? 'Custom request' : 'Not chosen yet') }}<br><span class="small muted">{{ plural($q, 'piece') }}</span></span><span>{{ $est && $est['valid'] ? money($est['total']) : '—' }}</span></div>
                    @endforeach
                    <div class="summary-line muted"><span>Artwork files</span><span>{{ count($files) }}</span></div>
                    <div class="summary-total"><span>{{ plural($totalQty, 'piece') }}<br><span class="small muted">Indicative guide{{ $allPriced ? '' : ' (partial)' }}</span></span><strong>{{ $total ? money($total) : '—' }}</strong></div>
                    <p class="help mt-1">Your quote may differ — bulk quotes can include better pricing than the online estimate.</p>
                    <button type="button" class="btn btn--primary btn--block mt-2" wire:click="submit" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit"><x-icon name="clipboard" />Submit quote request</span>
                        <span wire:loading wire:target="submit"><span class="spinner" aria-hidden="true"></span> Sending request…</span>
                    </button>
                </div>
            </aside>
        </div>
    @endif
</div>
