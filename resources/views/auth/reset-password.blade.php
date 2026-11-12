<x-layouts.app page="account" title="Set a new password">
    <div class="container">
        <x-breadcrumbs light :items="[['Home', route('home')], ['Set a new password']]" />
        <div class="section" style="padding-top:16px;max-width:520px">
            <div class="card card--pad-lg">
                <h1 class="h2" style="font-size:1.8rem">Set a new password</h1>
                <livewire:auth.reset-password :token="$token" :email="$email" />
            </div>
        </div>
    </div>
</x-layouts.app>
