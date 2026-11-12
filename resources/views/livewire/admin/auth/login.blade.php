<form wire:submit="login" novalidate>
    <div class="field @error('email') is-invalid @enderror">
        <label class="label" for="lg-email">Email</label>
        <input class="input" id="lg-email" type="email" wire:model="email" autocomplete="username" autofocus @error('email') aria-invalid="true" aria-describedby="err-lg-email" @enderror>
        @error('email')<p class="error-msg" id="err-lg-email">{{ $message }}</p>@enderror
    </div>
    <div class="field @error('password') is-invalid @enderror">
        <label class="label" for="lg-pass">Password</label>
        <input class="input" id="lg-pass" type="password" wire:model="password" autocomplete="current-password" @error('password') aria-invalid="true" @enderror>
        @error('password')<p class="error-msg">{{ $message }}</p>@enderror
    </div>
    <label class="check mt-2"><input type="checkbox" wire:model="remember"><span>Keep me signed in on this device</span></label>
    <button class="btn btn--dark btn--block btn--lg mt-3" type="submit" wire:loading.attr="disabled" wire:target="login">
        <span wire:loading.remove wire:target="login">Sign in</span>
        <span wire:loading wire:target="login"><span class="spinner" aria-hidden="true"></span> Signing in…</span>
    </button>
    <p class="small text-center mt-2 mb-0"><a href="{{ route('password.request') }}">Forgot password?</a></p>
</form>
