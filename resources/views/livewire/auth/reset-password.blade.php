<form wire:submit="resetPassword" novalidate>
    <div class="field @error('email') is-invalid @enderror">
        <label class="label" for="rp-email">Email</label>
        <input class="input" id="rp-email" type="email" wire:model="email" autocomplete="username" @error('email') aria-invalid="true" @enderror>
        @error('email')<p class="error-msg">{{ $message }}</p>@enderror
    </div>
    <div class="field @error('password') is-invalid @enderror">
        <label class="label" for="rp-pass">New password</label>
        <input class="input" id="rp-pass" type="password" wire:model="password" autocomplete="new-password" autofocus @error('password') aria-invalid="true" @enderror>
        @error('password')<p class="error-msg">{{ $message }}</p>@enderror
        <p class="help">At least 8 characters.</p>
    </div>
    <div class="field">
        <label class="label" for="rp-pass2">Confirm new password</label>
        <input class="input" id="rp-pass2" type="password" wire:model="password_confirmation" autocomplete="new-password">
    </div>
    <button class="btn btn--dark btn--block mt-3" type="submit" wire:loading.attr="disabled">Set new password</button>
</form>
