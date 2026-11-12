<div>
    @if ($ready->isEmpty() && $quoteLines->isEmpty())
        <div class="section" style="padding-top:24px">
            <x-empty-state icon="cart" title="Your cart is empty" text="Start a custom design or pick a ready-to-wear design.">
                <a class="btn btn--primary" href="{{ route('customize') }}">Start designing</a>
                <a class="btn btn--outline" href="{{ route('shop') }}">Browse products</a>
            </x-empty-state>
        </div>
    @else
        <div class="cart-layout">
            <div>
                @if ($ready->isNotEmpty())
                    <section class="cart-group" aria-labelledby="g-ready">
                        <div class="cart-group__head">
                            <h2 id="g-ready"><x-icon name="check-circle" />Ready for checkout <span class="badge badge--muted">{{ $ready->count() }}</span></h2>
                        </div>
                        @foreach ($ready as $item)
                            @include('livewire.cart.partials.item', ['item' => $item])
                        @endforeach
                    </section>
                @endif

                @if ($quoteLines->isNotEmpty())
                    @php $anyLayout = $quoteLines->contains(fn ($i) => $i->layout_review); @endphp
                    <section class="cart-group" aria-labelledby="g-quote">
                        <div class="cart-group__head">
                            <h2 id="g-quote"><x-icon name="clipboard" />{{ $anyLayout ? 'Needs a quote or layout review' : 'Needs a quote' }} <span class="badge badge--quote">{{ $quoteLines->count() }}</span></h2>
                            <button type="button" class="btn btn--dark btn--sm" wire:click="openQuote">{{ $anyLayout ? 'Request layout review & quote' : 'Request quote for these items' }}</button>
                        </div>
                        <div class="alert alert--warn mb-2"><x-icon name="info" /><span>These items can’t be checked out yet. Send them as a quote request; once you accept the quote in your account, you can add it to your cart and check out.</span></div>
                        @foreach ($quoteLines as $item)
                            @include('livewire.cart.partials.item', ['item' => $item])
                        @endforeach
                    </section>
                @endif

                <p class="mt-3"><a class="arrow-link" href="{{ route('shop') }}"><x-icon name="arrow-left" class="icon--sm" /> Continue shopping</a></p>
            </div>

            <aside aria-label="Order summary">
                <div class="summary">
                    <h2 class="card__title">Order summary</h2>
                    <div class="summary-line"><span>Subtotal ({{ plural($ready->count(), 'line') }})</span><span>{{ money($totals['subtotal']) }}</span></div>
                    @if ($totals['discount'])
                        <div class="summary-line summary-line--discount">
                            <span>Coupon {{ $totals['couponCode'] }} <button type="button" class="link-btn small" wire:click="removeCoupon">Remove</button></span>
                            <span>− {{ money($totals['discount']) }}</span>
                        </div>
                    @endif
                    @if ($totals['couponError'])
                        <p class="error-msg">{{ $totals['couponCode'] }}: {{ $totals['couponError'] }} <button type="button" class="link-btn small" wire:click="removeCoupon">Remove</button></p>
                    @endif
                    <div class="summary-line muted"><span>Delivery</span><span>Calculated at checkout</span></div>
                    @if ($quoteLines->isNotEmpty())
                        <div class="summary-line muted"><span>Quote items ({{ $quoteLines->count() }})</span><span>Priced by quote</span></div>
                    @endif
                    <div class="summary-total"><span>Estimated total</span><strong>{{ money($totals['total']) }}</strong></div>

                    @unless ($totals['couponCode'])
                        <form class="coupon-form" wire:submit="applyCoupon" novalidate>
                            <label class="sr-only" for="coupon">Coupon code</label>
                            <input class="input" id="coupon" wire:model="coupon" placeholder="Coupon code" autocomplete="off" @error('coupon') aria-invalid="true" aria-describedby="coupon-msg" @enderror>
                            <button class="btn btn--outline btn--sm" type="submit" wire:loading.attr="disabled" wire:target="applyCoupon">Apply</button>
                        </form>
                        @error('coupon')<p class="error-msg" id="coupon-msg" role="alert">{{ $message }}</p>@enderror
                    @endunless

                    @if ($totals['artworkCount'])
                        <div class="alert alert--info mt-2"><x-icon name="eye" /><span>{{ plural($totals['artworkCount'], 'item') }} {{ $totals['artworkCount'] === 1 ? 'needs' : 'need' }} artwork approval. You’ll receive a proof before printing starts.</span></div>
                    @endif

                    @if ($ready->isNotEmpty())
                        <a class="btn btn--primary btn--block btn--lg mt-2" href="{{ route('checkout') }}">Go to checkout <x-icon name="arrow-right" /></a>
                    @else
                        <button class="btn btn--primary btn--block btn--lg mt-2" disabled>Checkout unavailable</button>
                        <p class="help mt-1">All items in your cart need a quote.</p>
                    @endif
                    <p class="help mt-2 mb-0">Pay by cash on delivery or bank transfer. Prices are indicative and confirmed by the team after order review.</p>
                </div>
            </aside>
        </div>
    @endif

    {{-- Edit sizes & quantity (custom garments) --}}
    @if ($editing)
        <div class="modal-backdrop" wire:click.self="closeSizes" @keydown.escape.window="$wire.closeSizes()">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="sz-title">
                <div class="modal__head"><h2 id="sz-title">Edit sizes &amp; quantity</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="closeSizes" aria-label="Close"><x-icon name="x" /></button></div>
                <div class="modal__body">
                    <form wire:submit="saveSizes" novalidate>
                        <p class="small muted">{{ $editing->product->name }}</p>
                        <div class="field mb-2">
                            <label class="label" for="sz-color">Garment colour</label>
                            <select class="select" id="sz-color" wire:model.live="editColor">
                                @foreach ($editing->product->colors as $c)<option value="{{ $c->code }}">{{ $c->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="size-grid @error('editSizes') is-invalid @enderror">
                            @foreach ($editing->product->sizes ?? [] as $s)
                                <div class="size-cell"><label for="m-sz-{{ $s }}">{{ $s }}</label><input id="m-sz-{{ $s }}" type="number" min="0" inputmode="numeric" wire:model.live.debounce.300ms="editSizes.{{ $s }}" placeholder="0"></div>
                            @endforeach
                        </div>
                        @error('editSizes')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                        <p class="mt-2 mb-0"><strong>Total: {{ $editEstimate['qty'] ?? 0 }}</strong> ·
                            <span class="muted">{{ ! empty($editEstimate['valid']) ? money($editEstimate['total']).' indicative' : ($editEstimate['errors'][0] ?? '') }}</span></p>
                    </form>
                </div>
                <div class="modal__foot">
                    <button type="button" class="btn btn--sm btn--ghost" wire:click="closeSizes">Cancel</button>
                    <button type="button" class="btn btn--sm btn--primary" wire:click="saveSizes" wire:loading.attr="disabled">Update item</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Quote request for quote-only lines --}}
    @if ($showQuote)
        <div class="modal-backdrop" wire:click.self="closeQuote" @keydown.escape.window="$wire.closeQuote()">
            <div class="modal modal--lg" role="dialog" aria-modal="true" aria-labelledby="rq-title">
                <div class="modal__head"><h2 id="rq-title">{{ $sentQuote ? 'Quote request received' : 'Request a quote' }}</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="closeQuote" aria-label="Close"><x-icon name="x" /></button></div>
                @if ($sentQuote)
                    <div class="modal__body">
                        <div class="confirm-hero" style="padding:8px">
                            <div class="confirm-hero__icon"><x-icon name="check" /></div>
                            <p>Your reference is</p><p><span class="ref-code">{{ $sentQuote }}</span></p>
                            <p class="small">The team will review your request and send a quote. You can follow it in your account.</p>
                        </div>
                    </div>
                    <div class="modal__foot"><button type="button" class="btn btn--sm btn--primary" wire:click="closeQuote">Close</button></div>
                @else
                    <div class="modal__body">
                        <form wire:submit="submitQuote" novalidate>
                            @include('partials.form-errors')
                            <div class="alert alert--info mb-2"><x-icon name="info" /><span>{{ plural($quoteLines->count(), 'cart line') }} will be sent with their specifications and artwork. They are removed from your cart when you send the request.</span></div>
                            <div class="field-row">
                                <div class="field @error('qName') is-invalid @enderror"><label class="label" for="rq-name">Full name <span class="req">*</span></label><input class="input" id="rq-name" wire:model="qName" autocomplete="name"></div>
                                <div class="field"><label class="label" for="rq-company">Company <span class="opt">optional</span></label><input class="input" id="rq-company" wire:model="qCompany"></div>
                            </div>
                            <div class="field-row">
                                <div class="field @error('qEmail') is-invalid @enderror"><label class="label" for="rq-email">Email <span class="req">*</span></label><input class="input" id="rq-email" type="email" wire:model="qEmail" autocomplete="email"></div>
                                <div class="field @error('qPhone') is-invalid @enderror"><label class="label" for="rq-phone">Phone / WhatsApp <span class="req">*</span></label><input class="input" id="rq-phone" type="tel" wire:model="qPhone" autocomplete="tel"></div>
                            </div>
                            <div class="field-row">
                                <div class="field @error('qCity') is-invalid @enderror"><label class="label" for="rq-city">City <span class="req">*</span></label><input class="input" id="rq-city" wire:model="qCity"></div>
                                <div class="field @error('qDeadline') is-invalid @enderror"><label class="label" for="rq-deadline">Needed by <span class="opt">optional</span></label><input class="input" id="rq-deadline" type="date" wire:model="qDeadline" min="{{ now()->addDay()->toDateString() }}"></div>
                            </div>
                            <div class="field"><label class="label" for="rq-notes">Notes <span class="opt">optional</span></label><textarea class="textarea" id="rq-notes" wire:model="qNotes" style="min-height:70px"></textarea></div>
                            <label class="check mt-2 @error('qConsent') is-invalid @enderror"><input type="checkbox" wire:model="qConsent"><span>I agree that MKS Fashion may contact me about this request. <span class="req">*</span></span></label>
                        </form>
                    </div>
                    <div class="modal__foot">
                        <button type="button" class="btn btn--sm btn--ghost" wire:click="closeQuote">Cancel</button>
                        <button type="button" class="btn btn--sm btn--primary" wire:click="submitQuote" wire:loading.attr="disabled" wire:target="submitQuote">Send quote request</button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
