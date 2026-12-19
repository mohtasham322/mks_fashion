<x-layouts.app page="bulk" title="Bulk order & quote request" description="Request a quote for bulk T-shirts, uniforms, hoodies and DTF prints from MKS Fashion.">
    <x-page-hero title="Bulk order & quote request" :crumbs="[['Home', route('home')], ['Bulk order / quote']]">
        <p>Tell us what you need — products, quantities, sizes and artwork. The MKS team reviews every request and replies with a quote.</p>
    </x-page-hero>
    <div class="container">
        <livewire:quotes.bulk-order-form :design="request()->integer('design') ?: null" :from-cart="request('from') === 'cart'" />
    </div>

    {{-- Quantity discounts (moved here from the home page). Values: Admin → Pricing rules --}}
    @inject('pricing', 'App\Services\Pricing\PricingService')
    @php $tiers = $pricing->rules()['tierSets']['apparel']['tiers'] ?? []; @endphp
    @if ($tiers)
        <section class="section section--cream" aria-labelledby="bulk-title">
            <div class="container split">
                <div>
                    <p class="eyebrow">Quantity discounts</p>
                    <h2 id="bulk-title">Better pricing as your order grows</h2>
                    <p class="muted">Mix sizes in one line and the per-piece price drops automatically at each tier. Orders above the instant-pricing limit are reviewed and quoted by the team.</p>
                    <a class="arrow-link" href="{{ route('customize') }}">Price it in the builder <x-icon name="arrow-right" class="icon--sm" /></a>
                </div>
                <div>
                    <div class="table-wrap">
                        <table class="table" aria-describedby="tier-note">
                            <caption class="sr-only">Apparel quantity tiers</caption>
                            <thead><tr><th scope="col">Quantity</th><th scope="col">Tier</th><th scope="col" class="num">Saving</th></tr></thead>
                            <tbody>
                                @foreach ($tiers as $i => $t)
                                    @php $next = $tiers[$i + 1] ?? null; @endphp
                                    <tr>
                                        <td>{{ fmt_qty($t['min']) }}{{ $next ? '–'.fmt_qty($next['min'] - 1) : '+' }} pcs</td>
                                        <td>{{ $t['label'] }}</td>
                                        <td class="num">@if ($t['discountPct']){{ fmt_qty($t['discountPct']) }}% off @else — @endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="help mt-1" id="tier-note">Quantity discounts for apparel. Final pricing is confirmed on your order or quote.</p>
                </div>
            </div>
        </section>
    @endif
</x-layouts.app>
