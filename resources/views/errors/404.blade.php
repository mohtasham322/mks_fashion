<x-layouts.app page="404" title="Page not found">
    <section class="container not-found">
        <p class="eyebrow" style="justify-content:center">Error 404</p>
        <div class="not-found__code" aria-hidden="true">4<span>0</span>4</div>
        <h1 style="font-size:clamp(1.6rem,3vw,2.2rem)">This page didn’t make it to print</h1>
        <p class="muted" style="max-width:520px;margin:0 auto 24px">The link may be broken or the page may have moved. Try a search, or pick up from one of these.</p>
        <form class="input-addon" role="search" action="{{ route('shop') }}" style="max-width:460px;margin:0 auto 24px">
            <x-icon name="search" />
            <label class="sr-only" for="nf-q">Search products</label>
            <input class="input" id="nf-q" name="q" type="search" placeholder="Search products…">
        </form>
        <div class="row" style="justify-content:center">
            <a class="btn btn--primary" href="{{ route('home') }}">Go to homepage</a>
            <a class="btn btn--dark" href="{{ route('customize') }}">Start a custom design</a>
            <a class="btn btn--outline" href="{{ route('shop') }}">Browse products</a>
            <a class="btn btn--ghost" href="{{ route('contact') }}">Contact us</a>
        </div>
    </section>
</x-layouts.app>
