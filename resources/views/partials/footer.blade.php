{{-- Storefront footer (port of ui/layout.js footerHtml). Data from StorefrontComposer. --}}
@php
    $contact = setting('store.contact', []);
    $line = function (?string $value, string $fallback, string $icon, ?string $href = null) {
        $ic = \App\Support\Icons::svg($icon, 'icon--sm');
        if ($value) {
            return '<li>'.$ic.($href ? '<a href="'.e($href).'">'.e($value).'</a>' : '<span>'.e($value).'</span>').'</li>';
        }

        return '<li>'.$ic.'<span class="ph" title="Placeholder — add in Admin → Settings">'.e($fallback).'</span></li>';
    };
@endphp
<footer class="site-footer">
    <div class="container">
        <div class="footer-top">
            <div class="footer-brand">
                <img src="{{ asset('assets/img/brand/mks-logo-dark.png') }}" alt="MKS Fashion" width="253" height="240">
                <p class="tagline">Your Design. Your Style. <span>We Print It.</span></p>
                <p class="small">Custom T-shirt &amp; DTF printing — single pieces and bulk orders.</p>
            </div>
            <div>
                <h2>Shop</h2>
                <ul>
                    @foreach ($navCategories as $c)
                        <li><a href="{{ route('category', $c) }}">{{ $c->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2>Order</h2>
                <ul>
                    <li><a href="{{ route('customize') }}">Custom design builder</a></li>
                    <li><a href="{{ route('bulk-order') }}">Bulk order / quote</a></li>
                    <li><a href="{{ route('cart') }}">Cart</a></li>
                    <li><a href="{{ route('account') }}">My account</a></li>
                    <li><a href="{{ route('services') }}">Services</a></li>
                </ul>
            </div>
            <div>
                <h2>Help</h2>
                <ul>
                    <li><a href="{{ route('faq') }}">FAQ</a></li>
                    <li><a href="{{ route('policy', 'artwork') }}">Artwork guidelines</a></li>
                    <li><a href="{{ route('policy', 'shipping') }}">Delivery policy</a></li>
                    <li><a href="{{ route('policy', 'returns') }}">Returns &amp; reprints</a></li>
                    <li><a href="{{ route('policy', 'privacy') }}">Privacy policy</a></li>
                    <li><a href="{{ route('policy', 'terms') }}">Terms of service</a></li>
                </ul>
            </div>
            <div>
                <h2>Contact</h2>
                <ul class="footer-contact">
                    {!! $line($contact['phone'] ?? null, 'Phone — to be added', 'phone', ! empty($contact['phone']) ? 'tel:'.preg_replace('/\s/', '', $contact['phone']) : null) !!}
                    {!! $line($contact['whatsapp'] ?? null, 'WhatsApp — to be added', 'message', whatsapp_url($contact['whatsapp'] ?? null)) !!}
                    {!! $line($contact['email'] ?? null, 'Email — to be added', 'mail', ! empty($contact['email']) ? 'mailto:'.$contact['email'] : null) !!}
                    {!! $line($contact['address'] ?? null, 'Studio address — to be added', 'pin') !!}
                    <li><x-icon name="external" class="icon--sm" /><span>{{ setting('store.domain', 'mksfashion.com') }}</span></li>
                </ul>
                <p class="mt-2"><a class="btn btn--outline-light btn--sm" href="{{ route('contact') }}">Send a message</a></p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ now()->year }} MKS Fashion. Quality is our first priority.</span>
            <span class="row" style="gap:10px">
                <a href="{{ route('policy', 'privacy') }}">Privacy</a>
                <a href="{{ route('policy', 'terms') }}">Terms</a>
            </span>
        </div>
    </div>
</footer>
