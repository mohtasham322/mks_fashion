<x-layouts.app page="services" title="Printing services" description="Custom T-shirts, hoodies and polos, DTF transfers and printing by the metre from the MKS Fashion studio.">
    <x-page-hero title="Printing services" :crumbs="[['Home', route('home')], ['Services']]">
        <p>From a single custom tee to bulk team kits and DTF transfers — here’s what the MKS studio can print for you.</p>
    </x-page-hero>

    @foreach ($categories as $i => $c)
        <section class="section {{ $i % 2 ? 'section--cream' : '' }}" aria-labelledby="svc-{{ $c->slug }}">
            <div class="container split">
                <div @if ($i % 2) style="order:2" @endif>
                    <p class="eyebrow">{{ $c->purchase_type->value === 'custom' ? 'Custom print' : 'Ready to buy' }}</p>
                    <h2 id="svc-{{ $c->slug }}">{{ $c->name }}</h2>
                    <p class="muted">{{ $c->intro }}</p>
                    <ul class="info-list mb-3">
                        @foreach ($details[$c->slug] ?? [] as $d)
                            <li><x-icon name="check" /><span>{{ $d }}</span></li>
                        @endforeach
                    </ul>
                    <div class="row">
                        <a class="btn btn--dark" href="{{ route('category', $c) }}">View products</a>
                        @if ($c->purchase_type->value === 'custom')
                            <a class="btn btn--outline" href="{{ route('bulk-order') }}">Request a quote</a>
                        @endif
                    </div>
                </div>
                <div class="card" style="aspect-ratio:1.3;display:grid;place-items:center;background:linear-gradient(160deg,var(--cream-100),#f3e4cf)">
                    <div style="width:62%"><x-mockup :spec="\App\Support\Mockup::forCategory($c)" /></div>
                </div>
            </div>
        </section>
    @endforeach

    <section class="section section--teal" aria-labelledby="methods-title">
        <div class="container">
            <div class="section-head"><div><p class="eyebrow">Printing methods</p><h2 id="methods-title">Which method is right for you?</h2></div><p>Not sure? Choose “please advise” on a quote request and the team will recommend one.</p></div>
            <div class="grid-3">
                @foreach ($methods as $m)
                    <div class="step">
                        <h3>{{ $m['label'] }}</h3>
                        <p>{{ $m['description'] }}</p>
                        <p class="mt-1 small" style="color:var(--cream)">{{ $m['minQty'] > 1 ? 'Minimum '.$m['minQty'].' pieces' : 'From 1 piece' }}{{ $m['setupFeePerArea'] ? ' · setup fee per location' : '' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="process-title">
        <div class="container container--narrow">
            <div class="section-head"><div><p class="eyebrow">Process</p><h2 id="process-title">What to expect</h2></div></div>
            <ol class="timeline">
                <li class="is-done"><strong>Configure or request a quote</strong><span class="muted">Use the builder for an instant indicative price, or send a bulk request.</span></li>
                <li class="is-done"><strong>Artwork review</strong><span class="muted">The team checks resolution, colours and placement.</span></li>
                <li class="is-done"><strong>Proof approval</strong><span class="muted">You approve a proof in your account — or ask for changes.</span></li>
                <li class="is-done"><strong>Production</strong><span class="muted">Printed and quality-checked in the studio.</span></li>
                <li class="is-current"><strong>Delivery or pickup</strong><span class="muted">Timeframes are confirmed by the team for each order.</span></li>
            </ol>
        </div>
    </section>

    {{-- Print quality (moved here from the home page) --}}
    <section class="section section--cream" aria-labelledby="quality-title">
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

    <x-cta-band title="Have a bigger project?" text="Teams, schools, events and businesses — tell us what you need.">
        <a class="btn btn--dark btn--lg" href="{{ route('bulk-order') }}">Request a bulk quote</a>
        <a class="btn btn--outline btn--lg" href="{{ route('contact') }}">Ask a question</a>
    </x-cta-band>
</x-layouts.app>
