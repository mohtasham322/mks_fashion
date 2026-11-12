<div>
    @if ($sent)
        <div class="alert alert--success" role="status"><x-icon name="check-circle" /><span>If an account exists for <strong>{{ $email }}</strong>, we’ve emailed a link to set a new password. It expires in 60 minutes.</span></div>
        <p class="small mt-2 mb-0"><a href="{{ route('login') }}">← Back to sign in</a></p>
    @else
        <form wire:submit="send" novalidate>
            <div class="field @error('email') is-invalid @enderror">
                <label class="label" for="fp-email">Email</label>
                <input class="input" id="fp-email" type="email" wire:model="email" autocomplete="email" inputmode="email" autofocus @error('email') aria-invalid="true" @enderror>
                @error('email')<p class="error-msg">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn--dark btn--block mt-3" type="submit" wire:loading.attr="disabled">Email me a reset link</button>
            <p class="small mt-2 mb-0"><a href="{{ route('login') }}">← Back to sign in</a></p>
        </form>
    @endif
</div>
