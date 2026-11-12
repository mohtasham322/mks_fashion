{{-- Toasts: Livewire `$this->dispatch('toast', message: '…', type: 'success')` or a session flash
     `->with('toast', ['message' => '…', 'type' => 'success'])` (see resources/js/app.js). --}}
@php $flash = request()->hasSession() ? session('toast') : null; @endphp
<div class="toasts" role="status" aria-live="polite" x-data="toasts" @toast.window="push($event.detail)"
     @if ($flash) x-init="push(@js(is_array($flash) ? $flash : ['message' => $flash]))" @endif>
    <template x-for="t in items" :key="t.id">
        <div class="toast" :class="'toast--' + (t.type || 'info')" :style="t.leaving ? 'transition:opacity .3s;opacity:0' : ''">
            <svg class="icon" aria-hidden="true" focusable="false"><use :href="'#i-' + (t.type === 'success' ? 'check-circle' : (t.type === 'error' ? 'alert' : 'info'))"></use></svg>
            <span x-text="t.message"></span>
            <template x-if="t.action && t.action.href"><a :href="t.action.href" x-text="t.action.label"></a></template>
            {{-- action.event → a Livewire event (e.g. "cart-undo" restores a removed cart line) --}}
            <template x-if="t.action && t.action.event"><button type="button" @click="Livewire.dispatch(t.action.event); items = items.filter(x => x.id !== t.id)" x-text="t.action.label"></button></template>
        </div>
    </template>
</div>
