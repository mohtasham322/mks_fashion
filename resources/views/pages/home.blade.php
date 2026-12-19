<x-layouts.app page="home" :image="! empty($hero['image']) ? photo_url($hero['image']) : null">
    <x-slot:head>
        @php
            $at = '@';
            $c = setting('store.contact', []);
            $org = array_filter([
                $at.'context' => 'https://schema.org',
                $at.'type' => 'Store',
                'name' => setting('store.storeName', 'MKS Fashion'),
                'slogan' => setting('store.tagline'),
                'url' => url('/'),
                'logo' => asset('assets/img/brand/mks-logo-light@lg.png'),
                'image' => ! empty($hero['image']) ? photo_url($hero['image']) : null,
                'telephone' => $c['phone'] ?? null ?: null,
                'email' => $c['email'] ?? null ?: null,
                'address' => ! empty($c['address']) ? [$at.'type' => 'PostalAddress', 'streetAddress' => $c['address'], 'addressCountry' => 'PK'] : null,
                'currenciesAccepted' => setting('store.currencyCode', 'PKR'),
                'paymentAccepted' => 'Cash, Bank transfer',
                'sameAs' => array_values(array_filter(setting('store.social', []))) ?: null,
            ]);
            $site = [
                $at.'context' => 'https://schema.org',
                $at.'type' => 'WebSite',
                'name' => setting('store.storeName', 'MKS Fashion'),
                'url' => url('/'),
                'potentialAction' => [$at.'type' => 'SearchAction', 'target' => route('shop').'?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        <script type="application/ld+json">{!! json_encode($site, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    {{-- 1. Hero — kept short so products are close to the top. Text, buttons and first photo: Admin → Homepage content.
         On phones the photo comes first and the intro text and sticker are hidden (CSS). --}}
    <section class="hero hero--home" aria-labelledby="hero-title">
        <div class="hero__slash" aria-hidden="true"></div>
        <div class="container hero__inner">
            <div class="hero__text">
                <p class="eyebrow">{{ $hero['eyebrow'] ?? 'Custom T-shirt & DTF printing studio' }}</p>
                <h1 id="hero-title">
                    <span>{{ $hero['line1'] ?? 'Your Design.' }}</span>
                    <span>{{ $hero['line2'] ?? 'Your Style.' }}</span>
                    <span class="accent brush">{{ $hero['accent'] ?? 'We Print It.' }}</span>
                </h1>
                @if (! empty($hero['lead']))<p class="hero__lead">{{ $hero['lead'] }}</p>@endif
                <div class="hero__ctas">
                    <a class="btn btn--primary btn--lg" href="{{ site_url($hero['primaryLink'] ?? '/customize') }}"><span>{{ $hero['primaryLabel'] ?? 'Start a custom design' }}</span> <x-icon name="arrow-right" /></a>
                    @if (($hero['secondaryLabel'] ?? 'Shop ready designs') !== '')
                        <a class="btn btn--outline-light btn--lg" href="{{ site_url($hero['secondaryLink'] ?? '/c/ready-designs') }}"><span>{{ $hero['secondaryLabel'] ?? 'Shop ready designs' }}</span></a>
                    @endif
                </div>
            </div>
            <div class="hero__media">
                <div class="hero__photo hero-slider" x-data="heroSlider({{ count($slides) }})" @keydown="onKey($event)"
                     @touchstart.passive="touchStart($event)" @touchend="touchEnd($event)"
                     role="region" aria-roledescription="carousel" aria-label="MKS Fashion studio photos">
                    <div class="hero-slider__track" x-ref="track">
                        @foreach ($slides as $file => [$alt, $w, $h])
                            <figure class="hero-slider__slide" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ count($slides) }}" :aria-hidden="(real !== {{ $loop->index }}).toString()">
                                <img src="{{ photo_url($file) }}" alt="{{ $alt }}" width="{{ $w }}" height="{{ $h }}" @if ($loop->first) fetchpriority="high" @endif>
                            </figure>
                        @endforeach
                        {{-- Clone of slide 1 at the end → seamless right-to-left loop --}}
                        @php [$alt0, $w0, $h0] = reset($slides); @endphp
                        <figure class="hero-slider__slide" aria-hidden="true"><img src="{{ photo_url(array_key_first($slides)) }}" alt="" width="{{ $w0 }}" height="{{ $h0 }}"></figure>
                    </div>
                    <div class="hero-slider__controls">
                        <button type="button" class="hero-slider__pause" @click="togglePause()" :aria-label="paused ? 'Play slideshow' : 'Pause slideshow'">
                            <svg class="icon icon--sm" aria-hidden="true" focusable="false"><use :href="paused ? '#i-play' : '#i-pause'"></use></svg>
                        </button>
                        <div class="hero-slider__dots" role="group" aria-label="Choose slide">
                            @foreach ($slides as $file => $s)
                                <button type="button" class="hero-slider__dot" @click="goTo({{ $loop->index }})" :aria-current="(real === {{ $loop->index }}).toString()" aria-label="Show slide {{ $loop->iteration }}"></button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="hero__sticker"><small>Custom builder</small>Indicative price while you design →</div>
            </div>
        </div>
    </section>

    {{-- 2. Categories — names, order and visibility: Admin → Categories --}}
    @if ($categories->isNotEmpty())
        <section class="cat-strip" aria-labelledby="cats-title">
            <div class="container">
                <h2 class="sr-only" id="cats-title">Shop by category</h2>
                <ul class="rail rail--cats">
                    @foreach ($categories as ['category' => $c, 'photo' => $photo])
                        <li>
                            <a class="cat-tile" href="{{ route('category', $c) }}">
                                <span class="cat-tile__media @if ($photo) cat-tile__media--photo @endif" aria-hidden="true">
                                    @if ($photo)
                                        <img src="{{ $photo }}" alt="">
                                    @else
                                        <x-mockup :spec="\App\Support\Mockup::forCategory($c)" />
                                    @endif
                                </span>
                                <span class="cat-tile__name">{{ $c->name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 3. Featured products — Admin → Homepage content → Featured products, then products ticked "Featured" --}}
    @if ($featured->isNotEmpty())
        <section class="section section--compact" aria-labelledby="featured-title">
            <div class="container">
                <div class="section-head section-head--row">
                    <h2 id="featured-title">Popular right now</h2>
                    <a class="arrow-link" href="{{ route('shop') }}">View all <x-icon name="arrow-right" class="icon--sm" /></a>
                </div>
                <div class="product-grid product-grid--4">
                    @foreach ($featured as $p)
                        <x-product-card :product="$p" />
                    @endforeach
                </div>
                <div class="text-center mt-3"><a class="btn btn--dark" href="{{ route('shop') }}">View all products</a></div>
            </div>
        </section>
    @endif

    {{-- 4. Discounted products, or the newest ones when nothing is discounted --}}
    <x-product-rail id="sale-title" title="On sale" :products="$rows['sale']" :href="route('shop')" cream />
    <x-product-rail id="new-title" title="New arrivals" :products="$rows['new']" :href="route('shop', ['sort' => 'newest'])" cream />

    {{-- 5. Custom printing --}}
    <section class="section section--compact section--teal" aria-labelledby="custom-title">
        <div class="container custom-band">
            <div class="custom-band__photo"><img src="{{ photo_url('dtf-heat-press.jpg') }}" alt="A heat press applying a colourful DTF mountain design onto a black T-shirt" loading="lazy" width="1092" height="610"></div>
            <div>
                <h2 id="custom-title">Print your own design</h2>
                <ol class="mini-steps">
                    <li><strong>Choose a product</strong><span>T-shirt, hoodie or polo</span></li>
                    <li><strong>Upload your artwork</strong><span>See an indicative price instantly</span></li>
                    <li><strong>Approve your proof</strong><span>We print only after you say yes</span></li>
                </ol>
                <a class="btn btn--primary btn--lg" href="{{ route('customize') }}"><span>Start designing</span> <x-icon name="arrow-right" /></a>
            </div>
        </div>
    </section>

    {{-- 6. Ready-to-buy products --}}
    <x-product-rail id="ready-title" title="Ready to wear" :products="$rows['ready']" :href="route('shop', ['type' => 'standard'])" />

    {{-- 7. Trust strip — cash on delivery and WhatsApp follow Admin → Settings --}}
    @php $waTrust = whatsapp_url(setting('store.contact.whatsapp')); @endphp
    <section class="trust" aria-label="Why order from MKS Fashion">
        <ul class="container trust__list">
            <li><x-icon name="eye" /><span>Proof before we print</span></li>
            <li><x-icon name="shirt" /><span>Single &amp; bulk orders</span></li>
            @if (setting('store.payments.cod', true))
                <li><x-icon name="cash" /><span>Cash on delivery</span></li>
            @else
                <li><x-icon name="shield" /><span>Quality checked</span></li>
            @endif
            @if ($waTrust)
                <li><x-icon name="message" /><a href="{{ $waTrust }}" target="_blank" rel="noopener">Help on WhatsApp</a></li>
            @else
                <li><x-icon name="message" /><a href="{{ route('contact') }}">Ask us anything</a></li>
            @endif
        </ul>
    </section>

    {{-- 8. Reviews — real testimonials + published product reviews; hidden until there is at least one --}}
    @if ($reviews->isNotEmpty())
        <section class="section section--compact" aria-labelledby="reviews-title">
            <div class="container">
                <div class="section-head"><h2 id="reviews-title">What customers say</h2></div>
                <div class="rail rail--reviews" tabindex="0" role="region" aria-labelledby="reviews-title">
                    @foreach ($reviews as $r)
                        <figure class="testimonial">
                            <x-rating-stars :value="$r['rating']" />
                            <blockquote>{{ \Illuminate\Support\Str::limit($r['body'], 220) }}</blockquote>
                            <figcaption class="testimonial__who">
                                <span class="avatar">{{ initials($r['name']) }}</span>
                                <span>
                                    <strong>{{ $r['name'] }}</strong>@if ($r['verified']) <span class="review__verified"><x-icon name="check" class="icon--sm" />Verified buyer</span>@endif<br>
                                    @if ($r['product'])
                                        <a class="small" href="{{ route('product', $r['product']) }}#reviews">{{ $r['product']->name }}</a>
                                    @elseif ($r['note'])
                                        <span class="small muted">{{ $r['note'] }}</span>
                                    @endif
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 9. Bulk orders + prints only --}}
    <section class="section section--compact section--cream" aria-labelledby="more-title">
        <div class="container">
            <h2 class="sr-only" id="more-title">Bulk orders and prints only</h2>
            <div class="grid-2">
                <div class="path-card path-card--light">
                    <h3>Bulk &amp; team orders</h3>
                    <p class="mb-0 muted">@if ($maxDiscount > 0)Save up to {{ fmt_qty($maxDiscount) }}% per piece as your quantity grows.@else Prices per piece drop as your quantity grows.@endif Mix sizes in one order.</p>
                    <a class="btn btn--dark" href="{{ route('bulk-order') }}">Request a bulk quote</a>
                </div>
                <div class="path-card path-card--dark">
                    <h3>Prints only, no garment</h3>
                    <p class="mb-0">Already have garments? Order DTF transfers by the piece or printing by the metre.</p>
                    <div class="row">
                        <a class="btn btn--primary" href="{{ route('customize', ['path' => 'transfers']) }}">By the piece</a>
                        <a class="btn btn--outline-light" href="{{ route('customize', ['path' => 'meter']) }}">By the metre</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 10. FAQ — Admin → Homepage content → FAQs ("Show on homepage") --}}
    @if ($faqs->isNotEmpty())
        <section class="section section--compact" aria-labelledby="faq-title">
            <div class="container container--narrow">
                <div class="section-head section-head--row">
                    <h2 id="faq-title">Common questions</h2>
                    <a class="arrow-link" href="{{ route('faq') }}">All FAQs <x-icon name="arrow-right" class="icon--sm" /></a>
                </div>
                <div class="faq-list">
                    @foreach ($faqs as $f)
                        <details class="faq"><summary>{{ $f->question }}<x-icon name="plus" /></summary><div class="faq__body"><p>{{ $f->answer }}</p></div></details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.app>
