@php use App\Support\LineFormatter as LF; @endphp
<div x-data @checkout-step.window="$nextTick(() => { const h = $root.querySelector('#co-form h2'); if (h) { h.tabIndex = -1; h.focus(); } window.scrollTo({ top: 0, behavior: 'smooth' }); })">
    @if ($ready->isEmpty())
        <div class="section" style="padding-top:16px">
            <x-empty-state icon="cart" title="Nothing to check out yet" :text="$quoteCount ? 'The items in your cart need a quote before they can be ordered.' : 'Your cart is empty.'">
                <a class="btn btn--dark" href="{{ route('cart') }}">Back to cart</a>
                <a class="btn btn--outline" href="{{ route('shop') }}">Browse products</a>
            </x-empty-state>
        </div>
    @else
        <h1 class="mt-2">Checkout</h1>
        <div class="cart-layout" style="padding-top:0">
            <div>
                <div class="card card--pad-lg">
                    <ol class="stepper" aria-label="Checkout progress">
                        @foreach ($steps as $i => $s)
                            <li class="{{ $i < $step ? 'is-done' : ($i === $step ? 'is-current' : '') }}" @if ($i === $step) aria-current="step" @endif>
                                <button type="button" wire:click="goTo({{ $i }})" @disabled($i >= $step)>{{ $s }}@if ($i < $step)<span class="sr-only"> (completed — edit)</span>@endif</button>
                            </li>
                        @endforeach
                    </ol>

                    <form id="co-form" wire:submit="{{ $step < 3 ? 'next' : 'placeOrder' }}" novalidate>
                        @include('partials.form-errors')

                        @if ($step === 0)
                            <h2>Contact details</h2>
                            <p class="muted">We’ll use these to confirm your order and send proofs.</p>
                            @unless ($signedIn)
                                <p class="small"><a href="{{ route('login') }}">Sign in</a> to prefill your details, or continue as a guest.</p>
                            @endunless
                            <div class="field @error('name') is-invalid @enderror">
                                <label class="label" for="co-name">Full name <span class="req">*</span></label>
                                <input class="input" id="co-name" wire:model="name" autocomplete="name">
                                @error('name')<p class="error-msg">{{ $message }}</p>@enderror
                            </div>
                            <div class="field-row">
                                <div class="field @error('email') is-invalid @enderror">
                                    <label class="label" for="co-email">Email <span class="req">*</span></label>
                                    <input class="input" id="co-email" type="email" inputmode="email" wire:model="email" autocomplete="email">
                                    @error('email')<p class="error-msg">{{ $message }}</p>@enderror
                                </div>
                                <div class="field @error('phone') is-invalid @enderror">
                                    <label class="label" for="co-phone">Phone / WhatsApp <span class="req">*</span></label>
                                    <input class="input" id="co-phone" type="tel" inputmode="tel" wire:model="phone" autocomplete="tel">
                                    <p class="help">For delivery updates and artwork questions.</p>
                                    @error('phone')<p class="error-msg">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        @elseif ($step === 1)
                            <h2>Shipping address</h2>
                            <p class="muted">Collecting from the studio? You can choose pickup in the next step.</p>
                            <div class="field @error('address') is-invalid @enderror">
                                <label class="label" for="sh-address">Street address <span class="req">*</span></label>
                                <input class="input" id="sh-address" wire:model="address" autocomplete="street-address">
                                @error('address')<p class="error-msg">{{ $message }}</p>@enderror
                            </div>
                            <div class="field-row field-row--3">
                                <div class="field @error('city') is-invalid @enderror">
                                    <label class="label" for="sh-city">City <span class="req">*</span></label>
                                    <input class="input" id="sh-city" wire:model="city" autocomplete="address-level2">
                                    @error('city')<p class="error-msg">{{ $message }}</p>@enderror
                                </div>
                                <div class="field @error('postcode') is-invalid @enderror">
                                    <label class="label" for="sh-post">Postal code <span class="opt">optional</span></label>
                                    <input class="input" id="sh-post" wire:model="postcode" autocomplete="postal-code">
                                    @error('postcode')<p class="error-msg">{{ $message }}</p>@enderror
                                </div>
                                <div class="field">
                                    <label class="label" for="sh-country">Country <span class="req">*</span></label>
                                    <select class="select" id="sh-country" wire:model="country" autocomplete="country-name">
                                        <option>Pakistan</option>
                                        <option>Other — the team will confirm</option>
                                    </select>
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="sh-notes">Delivery notes <span class="opt">optional</span></label>
                                <textarea class="textarea" id="sh-notes" wire:model="notes" maxlength="500" placeholder="Landmark, gate code, best time to call…"></textarea>
                            </div>
                        @elseif ($step === 2)
                            <h2>Delivery method</h2>
                            <p class="muted">Timeframes are confirmed after order review.</p>
                            <fieldset><legend class="sr-only">Delivery method</legend>
                                <div class="options" style="grid-template-columns:1fr">
                                    @foreach ($shippingMethods as $m)
                                        <label class="option">
                                            <input type="radio" wire:model.live="shippingMethod" value="{{ $m->code }}">
                                            <span class="option__box"><span class="option__check" aria-hidden="true"></span>
                                                <span><span class="option__title">{{ $m->label }}</span><span class="option__meta">{{ $m->note }}</span></span>
                                                <span class="option__price">{{ (float) $m->fee ? money($m->fee) : 'Free' }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @else
                            <h2>Review &amp; payment</h2>
                            <div class="review-block"><div><h3>Contact</h3><p>{{ $name }}<br>{{ $email }} · {{ $phone }}</p></div><button type="button" class="link-btn small" wire:click="goTo(0)">Edit</button></div>
                            <div class="review-block"><div><h3>{{ $shippingMethod === 'pickup' ? 'Billing address' : 'Ship to' }}</h3><p>{{ $address }}, {{ $city }}{{ $postcode ? ' '.$postcode : '' }}, {{ $country }}</p></div><button type="button" class="link-btn small" wire:click="goTo(1)">Edit</button></div>
                            <div class="review-block"><div><h3>Delivery</h3><p>{{ $selectedShipping?->label }} — {{ (float) $selectedShipping?->fee ? money($selectedShipping->fee) : 'Free' }}</p></div><button type="button" class="link-btn small" wire:click="goTo(2)">Edit</button></div>

                            <h3 class="mt-3">Items ({{ $ready->count() }})</h3>
                            @foreach ($ready as $i)
                                @php $m = $i->mockup ?? []; @endphp
                                <div class="list-row" wire:key="rv-{{ $i->id }}">
                                    <span class="list-row__thumb">
                                        @if ($i->order_type === \App\Enums\OrderType::Standard &&($linePhoto = $i->product?->mainPhotoUrl()))
                                            {!! \App\Support\Mockup::photo($linePhoto) !!}
                                        @else
                                            {!! \App\Support\Mockup::render(['kind' => $m['kind'] ?? 'tee', 'color' => $m['color'] ?? 'white', 'graphic' => ! empty($m['art']) ? null : ($m['graphic'] ?? null), 'art' => $m['art'] ?? null]) !!}
                                        @endif
                                    </span>
                                    <div class="list-row__main">
                                        <div class="list-row__title">{{ $i->product?->name ?? 'Quoted job' }}</div>
                                        <div class="small muted">{{ LF::summary($i) }}{{ ! empty($i->config['sizes']) ? ' · '.LF::sizesText($i->config['sizes']) : '' }}</div>
                                        @if ($i->requires_artwork_approval)<span class="badge badge--warn mt-1"><x-icon name="eye" />Artwork approval required</span>@endif
                                    </div>
                                    <strong>{{ money($i->line_total) }}</strong>
                                </div>
                            @endforeach

                            <h3 class="mt-3">Payment method</h3>
                            <fieldset class="@error('paymentMethod') is-invalid @enderror"><legend class="sr-only">Payment method</legend>
                                <div class="options" style="grid-template-columns:1fr">
                                    @foreach ($paymentMethods as $value => $pm)
                                        <label class="option pay-option">
                                            <input type="radio" wire:model.live="paymentMethod" value="{{ $value }}">
                                            <span class="option__box"><span class="option__check" aria-hidden="true"></span>
                                                <x-icon :name="$value === 'cod' ? 'cash' : 'bank'" />
                                                <span><span class="option__title">{{ $pm->label() }}</span>
                                                    <span class="option__meta">{{ $value === 'cod' ? 'Pay in cash when your order is delivered or collected.' : 'Transfer the total to our bank account; we confirm payment before dispatch.' }}</span></span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('paymentMethod')<p class="error-msg">{{ $message }}</p>@enderror
                            </fieldset>

                            @if ($paymentMethod === 'transfer')
                                <div class="alert alert--info mt-2"><x-icon name="bank" />
                                    <div>
                                        <strong>Bank transfer details</strong><br>
                                        {{ $bank['accountTitle'] ?? '' }} · {{ $bank['bankName'] ?? '' }}<br>
                                        Account: {{ $bank['accountNumber'] ?? '' }} · IBAN: {{ $bank['iban'] ?? '' }}<br>
                                        <span class="small">{{ $bank['instructions'] ?? '' }}</span>
                                    </div>
                                </div>
                            @endif

                            <div class="field mt-3 @error('agree') is-invalid @enderror">
                                <label class="check"><input type="checkbox" wire:model="agree"><span>I have reviewed my order. I understand prices are confirmed by the team after review and custom items are printed only after I approve a proof. <span class="req">*</span></span></label>
                                @error('agree')<p class="error-msg">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        <div class="row row--between mt-4">
                            @if ($step > 0)
                                <button type="button" class="btn btn--ghost" wire:click="back"><x-icon name="arrow-left" class="icon--sm" />Back</button>
                            @else
                                <a class="btn btn--ghost" href="{{ route('cart') }}"><x-icon name="arrow-left" class="icon--sm" />Back to cart</a>
                            @endif
                            @if ($step < 3)
                                <button type="submit" class="btn btn--dark">Continue to {{ strtolower($steps[$step + 1]) }}<x-icon name="arrow-right" class="icon--sm" /></button>
                            @else
                                <button type="submit" class="btn btn--primary btn--lg" wire:loading.attr="disabled" wire:target="placeOrder">
                                    <span wire:loading.remove wire:target="placeOrder"><x-icon name="lock" />Place order</span>
                                    <span wire:loading wire:target="placeOrder"><span class="spinner" aria-hidden="true"></span> Placing order…</span>
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <aside aria-label="Order summary">
                <div class="summary">
                    <h2 class="card__title">Order summary</h2>
                    @foreach ($ready as $i)
                        <div class="summary-line"><span>{{ $i->product?->name ?? 'Quoted job' }} <span class="muted">· {{ LF::qtyText($i) }}</span></span><span>{{ money($i->line_total) }}</span></div>
                    @endforeach
                    <hr style="margin:10px 0">
                    <div class="summary-line"><span>Subtotal</span><span>{{ money($totals['subtotal']) }}</span></div>
                    @if ($totals['discount'])
                        <div class="summary-line summary-line--discount"><span>Coupon {{ $totals['couponCode'] }}</span><span>− {{ money($totals['discount']) }}</span></div>
                    @endif
                    @if ($totals['couponError'])
                        <p class="error-msg">{{ $totals['couponCode'] }}: {{ $totals['couponError'] }} <a href="{{ route('cart') }}">Edit cart</a></p>
                    @endif
                    <div class="summary-line"><span>Delivery</span><span>{{ $step >= 2 ? ($totals['shipping'] ? money($totals['shipping']) : 'Free') : 'Next steps' }}</span></div>
                    <div class="summary-total"><span>Total</span><strong>{{ money($totals['total']) }}</strong></div>
                    <p class="help mt-1">{{ setting('tax_note') }}</p>
                    @if ($quoteCount)
                        <div class="alert alert--warn mt-2"><x-icon name="clipboard" /><span>{{ plural($quoteCount, 'item') }} needing a quote {{ $quoteCount === 1 ? 'stays' : 'stay' }} in your cart. <a href="{{ route('cart') }}">Request quote</a></span></div>
                    @endif
                    <p class="small mt-2 mb-0"><a href="{{ route('cart') }}">Edit cart</a></p>
                </div>
            </aside>
        </div>
    @endif
</div>
