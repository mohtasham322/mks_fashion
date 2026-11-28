<form wire:submit="login" novalidate>
    <div class="field @error('email') is-invalid @enderror">
        <label class="label" for="si-email">Email</label>
        <input class="input" id="si-email" type="email" wire:model="email" autocomplete="username" inputmode="email" autofocus @error('email') aria-invalid="true" aria-describedby="err-si-email" @enderror>
        @error('email')<p class="error-msg" id="err-si-email">{{ $message }}</p>@enderror
    </div>
    <div class="field @error('password') is-invalid @enderror">
        <label class="label" for="si-pass">Password</label>
        <x-password-input id="si-pass" model="password" autocomplete="current-password"
            :aria-invalid="$errors->has('password') ? 'true' : null" :aria-describedby="$errors->has('password') ? 'err-si-pass' : null" />
        @error('password')<p class="error-msg" id="err-si-pass">{{ $message }}</p>@enderror
    </div>
    <label class="check mt-2"><input type="checkbox" wire:model="remember"><span>Keep me signed in on this device</span></label>
    <button class="btn btn--dark btn--block mt-3" type="submit" wire:loading.attr="disabled" wire:target="login">
        <span wire:loading.remove wire:target="login">Sign in</span>
        <span wire:loading wire:target="login"><span class="spinner" aria-hidden="true"></span> Signing in…</span>
    </button>
    <p class="small mt-2 mb-0"><a href="{{ route('password.request') }}">Forgot password?</a></p>
</form>
