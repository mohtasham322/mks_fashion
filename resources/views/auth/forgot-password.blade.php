<x-layouts.app page="account" title="Forgot password">
    <div class="container">
        <x-breadcrumbs light :items="[['Home', route('home')], ['Sign in', route('login')], ['Forgot password']]" />
        <div class="section" style="padding-top:16px;max-width:520px">
            <div class="card card--pad-lg">
                <h1 class="h2" style="font-size:1.8rem">Forgot your password?</h1>
                <p class="muted">Enter your email and we’ll send you a link to set a new password. This also works if you ordered as a guest and want to see your orders.</p>
                <livewire:auth.forgot-password />
            </div>
        </div>
    </div>
</x-layouts.app>
