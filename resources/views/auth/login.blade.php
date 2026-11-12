<x-layouts.app page="account" title="Sign in">
    <div class="container">
        <x-breadcrumbs light :items="[['Home', route('home')], ['Sign in']]" />
        <div class="section" style="padding-top:16px">
            <div class="grid-2" style="align-items:start">
                <div class="card card--pad-lg">
                    <h1 class="h2" style="font-size:1.8rem">Sign in</h1>
                    <livewire:auth.login />
                </div>
                <div class="card card--pad-lg">
                    <h2>New to MKS Fashion?</h2>
                    <p class="muted">An account lets you save designs, track orders, approve artwork proofs and reorder in a click.</p>
                    <ul class="info-list mb-3">
                        <li><x-icon name="save" />Save designs and come back later</li>
                        <li><x-icon name="eye" />Approve proofs before printing</li>
                        <li><x-icon name="repeat" />Reorder previous jobs</li>
                    </ul>
                    <a class="btn btn--outline" href="{{ route('register') }}">Create an account</a>
                    <p class="help mt-2">Ordered as a guest before? Use <a href="{{ route('password.request') }}">Forgot password</a> with the same email to set a password and see your orders.</p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
