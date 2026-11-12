<div class="card card--pad-lg" id="contact-card">
    @if ($sent)
        <div class="confirm-hero" tabindex="-1" x-init="$el.focus()">
            <div class="confirm-hero__icon"><x-icon name="check" /></div>
            <h2>Message received</h2>
            <p class="muted">Thanks, {{ $sentName }}. The team will reply by email{{ $phone ? ' or WhatsApp' : '' }}.</p>
            <p class="mt-3"><a class="btn btn--outline" href="{{ route('faq') }}">Browse the FAQ</a></p>
        </div>
    @else
        <h2>Send a message</h2>
        <form wire:submit="send" novalidate>
            @include('partials.form-errors')
            <div class="field-row">
                <div class="field @error('name') is-invalid @enderror">
                    <label class="label" for="ct-name">Name <span class="req">*</span></label>
                    <input class="input" id="ct-name" wire:model="name" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="err-name" @enderror>
                    @error('name')<p class="error-msg" id="err-name">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('email') is-invalid @enderror">
                    <label class="label" for="ct-email">Email <span class="req">*</span></label>
                    <input class="input" id="ct-email" wire:model="email" type="email" autocomplete="email" inputmode="email" @error('email') aria-invalid="true" aria-describedby="err-email" @enderror>
                    @error('email')<p class="error-msg" id="err-email">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="field-row">
                <div class="field @error('phone') is-invalid @enderror">
                    <label class="label" for="ct-phone">Phone / WhatsApp <span class="opt">optional</span></label>
                    <input class="input" id="ct-phone" wire:model="phone" type="tel" autocomplete="tel" inputmode="tel" @error('phone') aria-invalid="true" aria-describedby="err-phone" @enderror>
                    @error('phone')<p class="error-msg" id="err-phone">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('topic') is-invalid @enderror">
                    <label class="label" for="ct-topic">Topic <span class="req">*</span></label>
                    <select class="select" id="ct-topic" wire:model="topic" @error('topic') aria-invalid="true" aria-describedby="err-topic" @enderror>
                        <option value="">Choose a topic…</option>
                        @foreach ($topics as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
                    </select>
                    @error('topic')<p class="error-msg" id="err-topic">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="field">
                <label class="label" for="ct-order">Order or quote number <span class="opt">optional</span></label>
                <input class="input" id="ct-order" wire:model="order" placeholder="e.g. MKS-1048">
            </div>
            <div class="field @error('body') is-invalid @enderror">
                <label class="label" for="ct-msg">Message <span class="req">*</span></label>
                <textarea class="textarea" id="ct-msg" wire:model="body" maxlength="2000" @error('body') aria-invalid="true" aria-describedby="err-body" @enderror></textarea>
                <p class="help">At least 10 characters.</p>
                @error('body')<p class="error-msg" id="err-body">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn--primary mt-3" type="submit" wire:loading.attr="disabled" wire:target="send">
                <span wire:loading.remove wire:target="send"><x-icon name="message" />Send message</span>
                <span wire:loading wire:target="send"><span class="spinner" aria-hidden="true"></span> Sending…</span>
            </button>
        </form>
    @endif
</div>
