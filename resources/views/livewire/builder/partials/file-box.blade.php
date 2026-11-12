{{-- Upload box for one print-only design / gang sheet. Vars: $key, $file (artwork entry|null), $label, $accept --}}
<div wire:key="fb-{{ $key }}">
    @if (! $file)
        <div class="dropzone" x-data="{ drag: false }" :class="{ 'is-drag': drag }" @dragover="drag = true" @dragleave="drag = false" @drop="drag = false">
            <div wire:loading.remove wire:target="uploads.{{ $key }}">
                <div class="dropzone__icon"><x-icon name="upload" /></div>
                <label for="pf-{{ $key }}"><strong>{{ $label }}</strong> or drag it here</label>
                <p class="help mb-0">PNG (transparent background recommended), JPG, SVG, WEBP, PDF, AI, PSD · up to 25 MB</p>
            </div>
            <div class="loading-block" style="padding:12px" wire:loading wire:target="uploads.{{ $key }}"><span class="spinner"></span>Uploading…</div>
            <input id="pf-{{ $key }}" type="file" wire:model="uploads.{{ $key }}" accept="{{ $accept }}" aria-label="{{ $label }}">
        </div>
    @else
        <div class="file-item">
            <div class="file-item__thumb">@if (! empty($file['preview']))<img src="{{ $file['preview'] }}" alt="Preview of {{ $file['fileName'] }}">@else<x-icon name="file" />@endif</div>
            <div style="min-width:0;flex:1"><div class="file-item__name">{{ $file['fileName'] }}</div><div class="file-item__meta">{{ \App\Support\PrivateFiles::sizeText($file['fileSize'] ?? null) }}{{ ! empty($file['preview']) ? '' : ' · preview not available for this file type' }}</div></div>
            <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeFile('{{ $key }}')" aria-label="Remove {{ $file['fileName'] }}"><x-icon name="trash" /></button>
        </div>
    @endif
    @error('uploads.'.$key)<p class="error-msg" role="alert">{{ $message }}</p>@enderror
</div>
