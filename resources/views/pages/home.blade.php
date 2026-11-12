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
    {{-- Hero --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__slash" aria-hidden="true"></div>
        <div class="container hero__inner">
            <div>
                <p class="eyebrow">{{ $hero['eyebrow'] ?? 'Custom T-shirt & DTF printing studio' }}</p>
                <h1 id="hero-title">
                    <span>{{ $hero['line1'] ?? 'Your Design.' }}</span>
                    <span>{{ $hero['line2'] ?? 'Your Style.' }}</span>
                    <span class="accent brush">{{ $hero['accent'] ?? 'We Print It.' }}</span>
                </h1>
                <p class="hero__lead">{{ $hero['lead'] ?? '' }}</p>
                <div class="hero__ctas">
                    <a class="btn btn--primary btn--lg" href="{{ site_url($hero['primaryLink'] ?? '/customize') }}"><span>{{ $hero['primaryLabel'] ?? 'Start a custom design' }}</span> <x-icon name="arrow-right" /></a>
                    <a class="btn btn--outline-light btn--lg" href="{{ site_url($hero['secondaryLink'] ?? '/c/ready-designs') }}"><span>{{ $hero['secondaryLabel'] ?? 'Shop ready designs' }}</span></a>
                </div>
                <div class="hero__points">
                    <div class="hero__point"><span class="icon-ring"><x-icon name="shirt" /></span>Single &amp;<br>bulk orders</div>
                    <div class="hero__point"><span class="icon-ring"><x-icon name="palette" /></span>Print on light<br>&amp; dark fabrics</div>
                    <div class="hero__point"><span class="icon-ring"><x-icon name="check-circle" /></span>Proof before<br>we print</div>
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

    {{-- Services --}}
    <section class="section" aria-labelledby="services-title">
        <div class="container">
            <div class="section-head">
                <div><p class="eyebrow">What we print</p><h2 id="services-title">Everything your brand, team or event needs</h2></div>
                <p>Start with a ready product or bring your own artwork. Every custom order is checked by the MKS team before it goes to print.</p>
            </div>
            <div class="grid-4">
                @foreach ([
                    ['custom-t-shirts', 'shirt', 'Custom T-Shirts', 'Your artwork on quality cotton tees — front, back, chest or sleeve.'],
                    ['dtf-printing', 'printer', 'DTF Printing', 'Vibrant, detailed direct-to-film transfers by size or as gang sheets.'],
                    ['hoodies-sweatshirts', 'layers', 'Hoodies & Sweatshirts', 'Printed hoodies and crewnecks for teams, events and merch.'],
                    ['ready-designs', 'tag', 'Ready Designs', 'MKS studio tees ready to order by colour and size — no artwork needed.'],
                ] as [$slug, $icon, $name, $text])
                    <a class="service-tile card-link" href="{{ route('category', $slug) }}"><span class="icon-ring"><x-icon :name="$icon" /></span><h3>{{ $name }}</h3><p>{{ $text }}</p><span class="arrow-link">Explore <x-icon name="arrow-right" class="icon--sm" /></span></a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Purchase paths --}}
    <section class="section section--cream" aria-labelledby="paths-title">
        <div class="container">
            <div class="section-head">
                <div><p class="eyebrow">Two ways to order</p><h2 id="paths-title">Ready to wear, or printed your way</h2></div>
                <p>Minimum quantities differ by product and print method — each product page shows its own.</p>
            </div>
            <div class="grid-2">
                <div class="path-card path-card--dark">
                    <span class="badge badge--custom" style="align-self:flex-start">Custom print</span>
                    <h3>Bring your design</h3>
                    <ul>
                        <li><x-icon name="check" />Choose a tee, hoodie or polo</li>
                        <li><x-icon name="check" />Upload artwork and place it front, back, chest or sleeve</li>
                        <li><x-icon name="check" />Mix sizes and see an indicative price instantly</li>
                        <li><x-icon name="check" />Approve a proof before anything is printed</li>
                    </ul>
                    <a class="btn btn--primary" href="{{ route('customize') }}">Open the design builder</a>
                </div>
                <div class="path-card path-card--light">
                    <span class="badge badge--standard" style="align-self:flex-start">Ready to buy</span>
                    <h3>Shop studio designs</h3>
                    <ul>
                        @foreach (['Printed designs from the MKS studio', 'Pick colour and size, add to cart — no artwork needed', 'Blank tees for your own pressing too', 'Bulk pricing when you buy more'] as $li)
                            <li><svg class="icon" aria-hidden="true" style="color:var(--orange-700)"><use href="#i-check"></use></svg>{{ $li }}</li>
                        @endforeach
                    </ul>
                    <a class="btn btn--dark" href="{{ route('category', 'ready-designs') }}">Shop ready designs</a>
                </div>
            </div>
            <div class="grid-2 mt-3">
                <div class="card card--flat row" style="align-items:flex-start;flex-wrap:nowrap">
                    <span class="icon-ring"><x-icon name="shirt" /></span>
                    <div><h3 class="mb-1">Single orders</h3><p class="muted mb-1">One shirt for a gift or a sample before a big run. Most custom apparel starts at 1 piece with DTF printing.</p><a class="arrow-link" href="{{ route('customize') }}">Design one piece <x-icon name="arrow-right" class="icon--sm" /></a></div>
                </div>
                <div class="card card--flat row" style="align-items:flex-start;flex-wrap:nowrap">
                    <span class="icon-ring"><x-icon name="box" /></span>
                    <div><h3 class="mb-1">Bulk orders</h3><p class="muted mb-1">Teams, schools, events and staff uniforms. Prices per piece drop as quantities grow; very large runs are quoted.</p><a class="arrow-link" href="{{ route('bulk-order') }}">Request a bulk quote <x-icon name="arrow-right" class="icon--sm" /></a></div>
                </div>
            </div>
            <div class="path-card path-card--dark mt-3 prints-only-band">
                <div>
                    <span class="badge badge--custom">Prints only — no garment</span>
                    <h3 class="mt-1">Already have your garments or products?</h3>
                    <p class="mb-0" style="color:var(--cream-200)">Manufacturers, brands and makers can order printing only: DTF transfers / print stickers by the piece, or printing by the linear metre at a chosen roll width.</p>
                </div>
                <div class="row">
                    <a class="btn btn--primary" href="{{ route('customize', ['path' => 'transfers']) }}"><x-icon name="layers" />Transfers by quantity</a>
                    <a class="btn btn--outline-light" href="{{ route('customize', ['path' => 'meter']) }}"><x-icon name="ruler" />Printing by the metre</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Featured products --}}
    <section class="section" aria-labelledby="featured-title">
        <div class="container">
            <div class="section-head">
                <div><p class="eyebrow">Featured</p><h2 id="featured-title">Popular right now</h2></div>
                <a class="arrow-link" href="{{ route('shop') }}">View all products <x-icon name="arrow-right" class="icon--sm" /></a>
            </div>
            <div class="product-grid product-grid--4">
                @foreach ($featured as $p)
                    <x-product-card :product="$p" />
                @endforeach
            </div>
            <p class="mt-2"><span class="ph-note"><x-icon name="info" class="icon--sm" />All prices shown are placeholder, indicative prices for review — the MKS team will set final pricing.</span></p>
        </div>
    </section>

    {{-- How it works --}}
    <section class="section section--teal" aria-labelledby="how-title">
        <div class="container">
            <div class="section-head">
                <div><p class="eyebrow">How custom printing works</p><h2 id="how-title">From your idea to a finished print</h2></div>
                <p>No design software needed — upload what you have and the team will guide you.</p>
            </div>
            <ol class="steps" style="list-style:none;padding:0;margin:0">
                <li class="step"><div class="step__num">01</div><h3>Choose a product</h3><p>Tees, hoodies, polos or DTF transfers.</p></li>
                <li class="step"><div class="step__num">02</div><h3>Add your artwork</h3><p>Upload a file, pick print locations and mix sizes in one order.</p></li>
                <li class="step"><div class="step__num">03</div><h3>Check the price</h3><p>See an indicative price instantly, then add to cart or request a quote.</p></li>
                <li class="step"><div class="step__num">04</div><h3>Approve &amp; print</h3><p>We review your file and send a proof. Printing starts after you approve.</p></li>
            </ol>
            <div class="row mt-4"><a class="btn btn--primary" href="{{ route('customize') }}">Start designing</a><a class="btn btn--outline-light" href="{{ route('policy', 'artwork') }}">Artwork guidelines</a></div>
        </div>
    </section>

    {{-- Print quality --}}
    <section class="section" aria-labelledby="quality-title">
        <div class="container">
            <div class="section-head">
                <div><p class="eyebrow">Print quality</p><h2 id="quality-title">Bold prints. Quality finish.</h2></div>
                <p>Quality is our first priority — from file check to final press.</p>
            </div>
            <div class="showcase">
                <figure><img src="{{ photo_url('dtf-heat-press.jpg') }}" alt="A heat press applying a colourful DTF mountain design onto a black T-shirt" loading="lazy" width="1092" height="610"><figcaption><strong>DTF on dark cotton</strong>Full-colour detail pressed onto a black tee.</figcaption></figure>
                <figure><img src="{{ photo_url('dtf-printer-studio.jpg') }}" alt="A DTF printer producing film transfers next to a finished black T-shirt with a Never Give Up print" loading="lazy" width="1000" height="911"><figcaption><strong>Printed in studio</strong>Film transfers produced from your files.</figcaption></figure>
                <figure><img src="{{ photo_url('ready-design-tees.jpg') }}" alt="Folded round-neck T-shirts in several colours with printed designs" loading="lazy" width="900" height="480"><figcaption><strong>Any colour</strong>Light, dark and bright garments.</figcaption></figure>
            </div>
            <div class="q-points mt-4">
                <div class="q-point"><span class="icon-ring"><x-icon name="palette" /></span><div><strong>Vibrant colours</strong><span>Full-colour prints</span></div></div>
                <div class="q-point"><span class="icon-ring"><x-icon name="target" /></span><div><strong>Sharp details</strong><span>Fine lines and text</span></div></div>
                <div class="q-point"><span class="icon-ring"><x-icon name="shield" /></span><div><strong>Long-lasting</strong><span>Care guide included</span></div></div>
                <div class="q-point"><span class="icon-ring"><x-icon name="eye" /></span><div><strong>Proof first</strong><span>Approve before print</span></div></div>
            </div>
        </div>
    </section>

    {{-- Bulk band --}}
    <section class="section section--cream" aria-labelledby="bulk-title">
        <div class="container split">
            <div>
                <p class="eyebrow">Bulk &amp; team orders</p>
                <h2 id="bulk-title">Better pricing as your order grows</h2>
                <p class="muted">Mix sizes in one line and the per-piece price drops automatically at each tier. Orders above the instant-pricing limit are reviewed and quoted by the team.</p>
                <div class="row mt-3"><a class="btn btn--dark" href="{{ route('bulk-order') }}">Request a bulk quote</a><a class="arrow-link" href="{{ route('customize') }}">Or price it in the builder <x-icon name="arrow-right" class="icon--sm" /></a></div>
            </div>
            <div>
                <div class="table-wrap">
                    <table class="table" aria-describedby="tier-note">
                        <caption class="sr-only">Sample apparel quantity tiers</caption>
                        <thead><tr><th scope="col">Quantity</th><th scope="col">Tier</th><th scope="col" class="num">Saving</th></tr></thead>
                        <tbody>
                            @foreach ($tiers as $i => $t)
                                @php $next = $tiers[$i + 1] ?? null; @endphp
                                <tr>
                                    <td>{{ fmt_qty($t['min']) }}{{ $next ? '–'.fmt_qty($next['min'] - 1) : '+' }} pcs</td>
                                    <td>{{ $t['label'] }}</td>
                                    <td class="num">@if ($t['discountPct'])<span class="ph">{{ fmt_qty($t['discountPct']) }}% off</span>@else — @endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="help mt-1" id="tier-note">Placeholder tiers for apparel — editable by the MKS team in Admin → Pricing.</p>
            </div>
        </div>
    </section>

    {{-- Testimonials --}}
    <section class="section" aria-labelledby="reviews-title">
        <div class="container">
            <div class="section-head">
                <div><p class="eyebrow">Customer stories</p><h2 id="reviews-title">What customers say</h2></div>
                <span class="badge badge--placeholder">Sample content — replace with real reviews</span>
            </div>
            <div class="grid-3">
                @forelse ($testimonials as $t)
                    <figure class="testimonial">
                        <div class="stars" aria-label="{{ $t->rating }} out of 5 stars">@for ($i = 0; $i < $t->rating; $i++)<x-icon name="star" />@endfor</div>
                        <blockquote>{{ $t->body }}</blockquote>
                        <figcaption class="testimonial__who"><span class="avatar">{{ initials($t->name) }}</span><span><strong>{{ $t->name }}</strong><br><span class="small muted">{{ $t->role }} · sample</span></span></figcaption>
                    </figure>
                @empty
                    <x-empty-state icon="message" title="No testimonials yet" text="Add testimonials in Admin → Homepage content." />
                @endforelse
            </div>
        </div>
    </section>

    {{-- FAQ preview --}}
    <section class="section section--white" aria-labelledby="faq-title">
        <div class="container container--narrow">
            <div class="section-head">
                <div><p class="eyebrow">FAQ</p><h2 id="faq-title">Common questions</h2></div>
                <a class="arrow-link" href="{{ route('faq') }}">All FAQs <x-icon name="arrow-right" class="icon--sm" /></a>
            </div>
            <div class="faq-list">
                @foreach ($faqs as $f)
                    <details class="faq"><summary>{{ $f->question }}<x-icon name="plus" /></summary><div class="faq__body"><p>{{ $f->answer }}</p></div></details>
                @endforeach
            </div>
        </div>
    </section>

    <x-cta-band title="Your Design. Your Style. We Print It." text="Start with one piece or plan a bulk run — we are ready when you are.">
        <a class="btn btn--dark btn--lg" href="{{ route('customize') }}">Start designing</a>
        <a class="btn btn--outline btn--lg" href="{{ route('contact') }}">Ask a question</a>
    </x-cta-band>
</x-layouts.app>
