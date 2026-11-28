{{--
    Password field with a show/hide (eye) button.
    <x-password-input id="si-pass" model="password" autocomplete="current-password" />
    Extra attributes (autofocus, aria-invalid, aria-describedby…) are passed to the <input>.
    Inline Alpine state only, so it works even if resources/js/app.js fails to load.
--}}
@props(['id', 'model', 'autocomplete' => 'current-password'])
<div class="password-field" x-data="{ show: false }">
    <input {{ $attributes->merge(['class' => 'input']) }}
           id="{{ $id }}" type="password" :type="show ? 'text' : 'password'"
           wire:model="{{ $model }}" autocomplete="{{ $autocomplete }}"
           autocapitalize="off" autocorrect="off" spellcheck="false">
    <button type="button" class="password-field__toggle" @click="show = !show"
            aria-controls="{{ $id }}" aria-pressed="false" :aria-pressed="show.toString()"
            aria-label="Show password" :aria-label="show ? 'Hide password' : 'Show password'">
        <span :hidden="show">{!! \App\Support\Icons::svg('eye') !!}</span>
        <span hidden :hidden="!show">{!! \App\Support\Icons::svg('eye-off') !!}</span>
    </button>
</div>
