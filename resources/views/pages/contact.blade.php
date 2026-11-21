<x-layouts.app page="contact" title="Contact us" description="Questions about printing, artwork or an order? Send MKS Fashion a message.">
    <x-page-hero title="Contact us" :crumbs="[['Home', route('home')], ['Contact']]">
        <p>Questions about printing, artwork or an order? Send a message and the team will get back to you.</p>
    </x-page-hero>

    <section class="section">
        <div class="container cart-layout" style="padding:0">
            <livewire:contact-form />

            <aside aria-label="Contact details">
                <div class="stack">
                    {{-- Only details filled in under Admin → Settings are shown. --}}
                    @foreach ([
                        ['phone', 'Phone / WhatsApp', $contact['phone'] ?? ($contact['whatsapp'] ?? null)],
                        ['mail', 'Email', $contact['email'] ?? null],
                        ['pin', 'Studio', $contact['address'] ?? null],
                        ['clock', 'Hours', $contact['hours'] ?? null],
                    ] as [$icon, $label, $value])
                        @continue(blank($value))
                        <div class="contact-card">
                            <span class="icon-ring"><x-icon :name="$icon" /></span>
                            <div><strong>{{ $label }}</strong><br><span>{{ $value }}</span></div>
                        </div>
                    @endforeach
                </div>
            </aside>
        </div>
    </section>
</x-layouts.app>
