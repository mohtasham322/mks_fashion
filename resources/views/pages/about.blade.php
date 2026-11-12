<x-layouts.app page="about" title="About us" description="MKS Fashion is a custom printing studio for T-shirts and DTF transfers. Quality is our first priority.">
    <x-page-hero title="About MKS Fashion" :crumbs="[['Home', route('home')], ['About']]">
        <p>A custom printing studio for T-shirts and DTF transfers. Quality is our first priority.</p>
    </x-page-hero>

    <section class="section">
        <div class="container split">
            <div>
                <p class="eyebrow">Our story</p>
                <h2>Your design. Your style. <span class="accent">We print it.</span></h2>
                <p class="ph-note mb-2"><x-icon name="edit" class="icon--sm" />Template copy — the MKS team should replace this with their own story, founding year and location.</p>
                <p>MKS Fashion started with a simple idea: anyone should be able to turn an idea into a finished, great-looking print — whether that is one shirt for a birthday or hundreds for a race day.</p>
                <p>Today we print custom T-shirts, hoodies and polos, and produce DTF transfers for people who press their own garments.</p>
                <p>Every custom job is checked by a real person before it goes to print, and you approve a proof first. That is what “quality is our first priority” means to us.</p>
                <div class="row mt-3"><a class="btn btn--primary" href="{{ route('customize') }}">Start a design</a><a class="btn btn--outline" href="{{ route('services') }}">Our services</a></div>
            </div>
            <div class="split__img"><img src="{{ photo_url('dtf-printer-studio.jpg') }}" alt="Inside the print studio: a DTF printer producing transfers beside a finished black T-shirt" width="1000" height="911" loading="lazy"></div>
        </div>
    </section>

    <section class="section section--cream" aria-labelledby="values-title">
        <div class="container">
            <div class="section-head"><div><p class="eyebrow">What we stand for</p><h2 id="values-title">How we work</h2></div></div>
            <div class="grid-3">
                @foreach ([
                    ['target', 'Quality first', 'We check every file, print with care and inspect finished pieces before they leave the studio.'],
                    ['eye', 'Proof before print', 'Custom work is never printed without your approval, so there are no surprises.'],
                    ['users', 'Any size of order', 'Single pieces and bulk runs get the same attention. Minimums depend on the product and method.'],
                    ['palette', 'Bold, vibrant prints', 'DTF lets us print full-colour designs with fine detail on light and dark garments.'],
                    ['message', 'Clear communication', 'Indicative prices up front, and the team confirms final pricing and timeframes before production.'],
                    ['repeat', 'Easy reorders', 'Your designs and past orders live in your account so you can reorder quickly.'],
                ] as [$icon, $h, $text])
                    <div class="value-card"><h3><x-icon :name="$icon" />{{ $h }}</h3><p class="muted mb-0">{{ $text }}</p></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="studio-title">
        <div class="container">
            <div class="section-head"><div><p class="eyebrow">The studio</p><h2 id="studio-title">Where your prints are made</h2></div><p>Studio photos from MKS Fashion marketing material.</p></div>
            <div class="showcase">
                <figure><img src="{{ photo_url('studio-rack-tees.jpg') }}" alt="A rack of printed T-shirts in black, white, cream and orange" loading="lazy" width="1092" height="525"><figcaption><strong>Finished tees</strong>Printed and ready for collection.</figcaption></figure>
                <figure><img src="{{ photo_url('dtf-heat-press.jpg') }}" alt="Heat press applying a DTF transfer to a black T-shirt" loading="lazy" width="1092" height="610"><figcaption><strong>Heat press</strong>DTF transfers applied by hand.</figcaption></figure>
                <figure><img src="{{ photo_url('folded-brand-tees.jpg') }}" alt="Folded teal, orange and cream garments with the MKS Fashion logo" loading="lazy" width="300" height="380"><figcaption><strong>Brand colours</strong>Teal, orange and cream.</figcaption></figure>
            </div>
        </div>
    </section>

    <x-cta-band title="Ready to print something?" text="One piece or a thousand — let’s get started.">
        <a class="btn btn--dark btn--lg" href="{{ route('customize') }}">Start designing</a>
        <a class="btn btn--outline btn--lg" href="{{ route('contact') }}">Contact us</a>
    </x-cta-band>
</x-layouts.app>
