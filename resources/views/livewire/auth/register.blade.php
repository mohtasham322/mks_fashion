<form wire:submit="register" novalidate>
    @include('partials.form-errors')
    <div class="field @error('name') is-invalid @enderror">
        <label class="label" for="rg-name">Full name <span class="req">*</span></label>
        <input class="input" id="rg-name" wire:model="name" autocomplete="name" autofocus @error('name') aria-invalid="true" @enderror>
        @error('name')<p class="error-msg">{{ $message }}</p>@enderror
    </div>
    <div class="field-row">
        <div class="field @error('email') is-invalid @enderror">
            <label class="label" for="rg-email">Email <span class="req">*</span></label>
            <input class="input" id="rg-email" type="email" wire:model="email" autocomplete="email" inputmode="email" @error('email') aria-invalid="true" @enderror>
            @error('email')<p class="error-msg">{{ $message }}</p>@enderror
        </div>
        <div class="field @error('phone') is-invalid @enderror">
            <label class="label" for="rg-phone">Phone / WhatsApp <span class="opt">optional</span></label>
            <input class="input" id="rg-phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel" @error('phone') aria-invalid="true" @enderror>
            @error('phone')<p class="error-msg">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="field-row">
        <div class="field @error('password') is-invalid @enderror">
            <label class="label" for="rg-pass">Password <span class="req">*</span></label>
            <input class="input" id="rg-pass" type="password" wire:model="password" autocomplete="new-password" @error('password') aria-invalid="true" @enderror>
            @error('password')<p class="error-msg">{{ $message }}</p>@enderror
            <p class="help">At least 8 characters.</p>
        </div>
        <div class="field">
            <label class="label" for="rg-pass2">Confirm password <span class="req">*</span></label>
            <input class="input" id="rg-pass2" type="password" wire:model="password_confirmation" autocomplete="new-password">
        </div>
    </div>
    <label class="check mt-2"><input type="checkbox" wire:model="marketing"><span>Send me occasional offers and new designs (optional)</span></label>
    <button class="btn btn--primary btn--block mt-3" type="submit" wire:loading.attr="disabled" wire:target="register">
        <span wire:loading.remove wire:target="register">Create account</span>
        <span wire:loading wire:target="register"><span class="spinner" aria-hidden="true"></span> Creating account…</span>
    </button>
    <p class="small mt-2 mb-0">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</form>
