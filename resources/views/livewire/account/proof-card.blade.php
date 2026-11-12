<div class="proof-card mt-2">
    <div class="proof-card__img">
        @if ($img)<img src="{{ $img }}" alt="{{ $latest ? 'Proof' : 'Your artwork' }} for {{ $label }}">@else<x-icon name="file" class="icon--lg" />@endif
    </div>
    <div>
        <div class="row row--between"><strong>{{ $label }}</strong><x-status-badge :status="$a->status" /></div>
        <p class="small muted mb-1">
            @if ($a->file_name)File: @if ($download)<a href="{{ $download }}">{{ $a->file_name }}</a>@else{{ $a->file_name }}@endif @else No file uploaded yet @endif
        </p>
        <p class="small mb-1">{{ $a->status->customerMessage() }}</p>
        @if ($latest)
            <p class="small mb-1"><strong>Proof note:</strong> {{ $latest->note }} <span class="muted">— {{ $latest->created_at->diffForHumans() }}</span></p>
        @endif
        @if ($a->status->value === 'changes_requested' && $a->customer_notes)
            <p class="small mb-1"><strong>Your request:</strong> {{ $a->customer_notes }}</p>
        @endif

        @if ($a->status->value === 'proof_sent')
            @if ($confirming)
                <div class="alert alert--info mt-2"><x-icon name="info" /><div>
                    <strong>Approve this proof?</strong> Approving tells the team your artwork is ready to print exactly as shown.
                    <div class="row mt-1" style="gap:8px">
                        <button type="button" class="btn btn--primary btn--sm" wire:click="approve" wire:loading.attr="disabled"><x-icon name="check" class="icon--sm" />Approve proof</button>
                        <button type="button" class="btn btn--ghost btn--sm" wire:click="$set('confirming', false)">Cancel</button>
                    </div>
                </div></div>
            @elseif ($changing)
                <form class="mt-2" wire:submit="sendChanges" novalidate>
                    <div class="field @error('note') is-invalid @enderror">
                        <label class="label" for="chg-{{ $a->id }}">What should we change? <span class="req">*</span></label>
                        <textarea class="textarea" id="chg-{{ $a->id }}" maxlength="600" wire:model="note" placeholder="E.g. make the logo larger, change the text colour to white…"></textarea>
                        @error('note')<p class="error-msg">{{ $message }}</p>@enderror
                    </div>
                    <div class="row mt-1" style="gap:8px">
                        <button type="submit" class="btn btn--primary btn--sm" wire:loading.attr="disabled">Send request</button>
                        <button type="button" class="btn btn--ghost btn--sm" wire:click="$set('changing', false)">Cancel</button>
                    </div>
                </form>
            @else
                <div class="row mt-2">
                    <button type="button" class="btn btn--primary btn--sm" wire:click="$set('confirming', true)"><x-icon name="check" class="icon--sm" />Approve proof</button>
                    <button type="button" class="btn btn--outline btn--sm" wire:click="$set('changing', true)">Request changes</button>
                </div>
            @endif
        @endif

        @if (in_array($a->status->value, ['awaiting_upload', 'changes_requested'], true))
            <div class="dropzone mt-2" style="padding:12px">
                <div wire:loading.remove wire:target="upload"><label for="up-{{ $a->id }}"><strong>{{ $a->status->value === 'awaiting_upload' ? 'Upload artwork' : 'Upload a revised file' }}</strong></label></div>
                <div class="loading-block" style="padding:4px" wire:loading wire:target="upload"><span class="spinner"></span>Uploading…</div>
                <input id="up-{{ $a->id }}" type="file" wire:model="upload" accept=".png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf">
            </div>
            @error('upload')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
        @endif
    </div>
</div>
