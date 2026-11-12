<x-layouts.app page="contact" title="Contact us" description="Questions about printing, artwork or an order? Send MKS Fashion a message.">
    <x-page-hero title="Contact us" :crumbs="[['Home', route('home')], ['Contact']]">
        <p>Questions about printing, artwork or an order? Send a message and the team will get back to you.</p>
    </x-page-hero>

    <section class="section">
        <div class="container cart-layout" style="padding:0">
            <livewire:contact-form :order="request('order')" />

            <aside aria-label="Contact details">
                <div class="stack">
                    @foreach ([
                        ['phone', 'Phone / WhatsApp', $contact['phone'] ?? ($contact['whatsapp'] ?? null), 'To be added by the MKS team'],
                        ['mail', 'Email', $contact['email'] ?? null, 'To be added by the MKS team'],
                        ['pin', 'Studio', $contact['address'] ?? null, 'Address to be added by the MKS team'],
                        ['clock', 'Hours', $contact['hours'] ?? null, 'Opening hours to be added'],
                    ] as [$icon, $label, $value, $fallback])
                        <div class="contact-card">
                            <span class="icon-ring"><x-icon :name="$icon" /></span>
                            <div><strong>{{ $label }}</strong><br>
                                @if ($value)<span>{{ $value }}</span>@else<span class="ph">{{ $fallback }}</span>@endif
                            </div>
                        </div>
                    @endforeach
                    <div class="map-ph"><div><x-icon name="pin" class="icon--lg" /><br><strong>Map placeholder</strong><br><span class="small">Embed a map here once the studio address is confirmed.</span></div></div>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.app>
