<div>
    <div class="card card--pad-lg">
        <form wire:submit="save" novalidate>
            <div class="field-row">
                <div class="field @error('name') is-invalid @enderror"><label class="label" for="pf-name">Full name <span class="req">*</span></label><input class="input" id="pf-name" wire:model="name" autocomplete="name">@error('name')<p class="error-msg">{{ $message }}</p>@enderror</div>
                <div class="field"><label class="label" for="pf-company">Company <span class="opt">optional</span></label><input class="input" id="pf-company" wire:model="company" autocomplete="organization"></div>
            </div>
            <div class="field-row">
                <div class="field @error('email') is-invalid @enderror"><label class="label" for="pf-email">Email <span class="req">*</span></label><input class="input" id="pf-email" type="email" wire:model="email" autocomplete="email">@error('email')<p class="error-msg">{{ $message }}</p>@enderror</div>
                <div class="field @error('phone') is-invalid @enderror"><label class="label" for="pf-phone">Phone <span class="req">*</span></label><input class="input" id="pf-phone" type="tel" wire:model="phone" autocomplete="tel">@error('phone')<p class="error-msg">{{ $message }}</p>@enderror</div>
            </div>
            <div class="field"><label class="label" for="pf-address">Default address</label><input class="input" id="pf-address" wire:model="address" autocomplete="street-address"></div>
            <div class="field-row">
                <div class="field"><label class="label" for="pf-city">City</label><input class="input" id="pf-city" wire:model="city" autocomplete="address-level2"></div>
                <div class="field @error('postcode') is-invalid @enderror"><label class="label" for="pf-post">Postal code</label><input class="input" id="pf-post" wire:model="postcode" autocomplete="postal-code">@error('postcode')<p class="error-msg">{{ $message }}</p>@enderror</div>
            </div>
            <div class="field"><label class="check"><input type="checkbox" wire:model="marketing"><span>Send me occasional offers and new designs</span></label></div>
            <div class="row mt-3"><button type="submit" class="btn btn--dark" wire:loading.attr="disabled" wire:target="save">Save changes</button></div>
        </form>
    </div>

    <div class="card card--pad-lg mt-3">
        <h2 class="h4">{{ auth()->user()->password ? 'Change password' : 'Set a password' }}</h2>
        <form wire:submit="changePassword" novalidate>
            @if (auth()->user()->password)
                <div class="field @error('currentPassword') is-invalid @enderror"><label class="label" for="pw-cur">Current password</label><input class="input" id="pw-cur" type="password" wire:model="currentPassword" autocomplete="current-password">@error('currentPassword')<p class="error-msg">{{ $message }}</p>@enderror</div>
            @endif
            <div class="field-row">
                <div class="field @error('newPassword') is-invalid @enderror"><label class="label" for="pw-new">New password</label><input class="input" id="pw-new" type="password" wire:model="newPassword" autocomplete="new-password">@error('newPassword')<p class="error-msg">{{ $message }}</p>@enderror<p class="help">At least 8 characters.</p></div>
                <div class="field"><label class="label" for="pw-new2">Confirm new password</label><input class="input" id="pw-new2" type="password" wire:model="newPassword_confirmation" autocomplete="new-password"></div>
            </div>
            <div class="row mt-2"><button type="submit" class="btn btn--outline" wire:loading.attr="disabled" wire:target="changePassword">Update password</button></div>
        </form>
    </div>
</div>
