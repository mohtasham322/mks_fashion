{{-- Contact fields for the "Request a quote" dialog (needs App\Livewire\Concerns\CollectsQuoteContact). --}}
<div class="field-row">
    <div class="field @error('qName') is-invalid @enderror"><label class="label" for="rq-name">Full name <span class="req">*</span></label><input class="input" id="rq-name" wire:model="qName" autocomplete="name">@error('qName')<p class="error-msg">{{ $message }}</p>@enderror</div>
    <div class="field"><label class="label" for="rq-company">Company <span class="opt">optional</span></label><input class="input" id="rq-company" wire:model="qCompany" autocomplete="organization"></div>
</div>
<div class="field-row">
    <div class="field @error('qEmail') is-invalid @enderror"><label class="label" for="rq-email">Email <span class="req">*</span></label><input class="input" id="rq-email" type="email" wire:model="qEmail" autocomplete="email">@error('qEmail')<p class="error-msg">{{ $message }}</p>@enderror</div>
    <div class="field @error('qPhone') is-invalid @enderror"><label class="label" for="rq-phone">Phone / WhatsApp <span class="req">*</span></label><input class="input" id="rq-phone" type="tel" wire:model="qPhone" autocomplete="tel">@error('qPhone')<p class="error-msg">{{ $message }}</p>@enderror</div>
</div>
<div class="field-row">
    <div class="field @error('qCity') is-invalid @enderror"><label class="label" for="rq-city">City <span class="req">*</span></label><input class="input" id="rq-city" wire:model="qCity" autocomplete="address-level2">@error('qCity')<p class="error-msg">{{ $message }}</p>@enderror</div>
    <div class="field @error('qDeadline') is-invalid @enderror"><label class="label" for="rq-deadline">Needed by <span class="opt">optional</span></label><input class="input" id="rq-deadline" type="date" wire:model="qDeadline" min="{{ now()->addDay()->toDateString() }}">@error('qDeadline')<p class="error-msg">{{ $message }}</p>@enderror</div>
</div>
<div class="field"><label class="label" for="rq-notes">Notes <span class="opt">optional</span></label><textarea class="textarea" id="rq-notes" wire:model="qNotes" style="min-height:70px"></textarea></div>
<label class="check mt-2 @error('qConsent') is-invalid @enderror"><input type="checkbox" wire:model="qConsent"><span>I agree that MKS Fashion may contact me about this request. <span class="req">*</span></span></label>
@error('qConsent')<p class="error-msg">{{ $message }}</p>@enderror
