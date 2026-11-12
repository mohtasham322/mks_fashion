<x-layouts.app page="faq" title="FAQ" description="Answers about custom printing, DTF transfers, artwork, bulk pricing, delivery and payment at MKS Fashion.">
    <x-page-hero title="Frequently asked questions" :crumbs="[['Home', route('home')], ['FAQ']]">
        <p>Can’t find what you need? <a href="{{ route('contact') }}" style="color:var(--cream)">Send us a message</a>.</p>
    </x-page-hero>

    {{-- All FAQs are server-rendered (indexable); Alpine filters by topic and search text. --}}
    <section class="section" x-data="faqFilter">
        <div class="container container--narrow">
            <form class="input-addon mb-2" role="search" @submit.prevent>
                <x-icon name="search" />
                <label class="sr-only" for="faq-q">Search questions</label>
                <input class="input" id="faq-q" type="search" x-model.debounce.200ms="q" placeholder="Search questions, e.g. “artwork” or “minimum”">
            </form>
            <div class="cat-tabs" role="toolbar" aria-label="Filter by topic">
                @foreach ($categories->prepend('All') as $c)
                    <button type="button" class="cat-tab" @click="cat = @js($c)" :aria-current="(cat === @js($c)).toString()" :aria-pressed="(cat === @js($c)).toString()">{{ $c }}</button>
                @endforeach
            </div>
            <p class="result-count" role="status" aria-live="polite" x-text="count ? count + (count === 1 ? ' question' : ' questions') : ''"></p>

            <div class="faq-list" x-ref="list">
                @foreach ($faqs as $f)
                    <details class="faq" data-cat="{{ $f->category }}" data-text="{{ mb_strtolower($f->question.' '.$f->answer) }}" x-show="visible($el)">
                        <summary>{{ $f->question }}<x-icon name="plus" /></summary>
                        <div class="faq__body"><p>{{ $f->answer }}</p><p class="small muted mb-0">Topic: {{ $f->category }}</p></div>
                    </details>
                @endforeach
            </div>
            <div x-show="count === 0" x-cloak>
                <x-empty-state icon="search" title="No matching questions" text="Try another word or ask us directly.">
                    <a class="btn btn--dark" href="{{ route('contact') }}">Contact us</a>
                </x-empty-state>
            </div>

            <p class="mt-3"><span class="ph-note">Some answers are placeholders for the MKS team to complete (delivery times).</span></p>
        </div>
    </section>
</x-layouts.app>
