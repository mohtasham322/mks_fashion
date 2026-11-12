<x-layouts.app page="account" title="Create an account">
    <div class="container">
        <x-breadcrumbs light :items="[['Home', route('home')], ['Create an account']]" />
        <div class="section" style="padding-top:16px">
            <div class="grid-2" style="align-items:start">
                <div class="card card--pad-lg">
                    <h1 class="h2" style="font-size:1.8rem">Create an account</h1>
                    <livewire:auth.register />
                </div>
                <div class="card card--pad-lg">
                    <h2>Why create an account?</h2>
                    <ul class="info-list mb-3">
                        <li><x-icon name="box" />Track every order — production, artwork and payment</li>
                        <li><x-icon name="eye" />Approve proofs or request changes before printing</li>
                        <li><x-icon name="clipboard" />Review and accept quotes</li>
                        <li><x-icon name="repeat" />Reorder previous jobs in a click</li>
                    </ul>
                    <p class="help mb-0">You can also check out as a guest.</p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
