{{-- Error summary box (port of ui.showErrors summary). Works in Livewire and normal forms. --}}
@if ($errors->any())
    <div class="alert alert--danger form-errors" role="alert" tabindex="-1">
        <x-icon name="alert" />
        <div>
            <strong>Please fix {{ $errors->count() === 1 ? 'this' : 'these '.$errors->count() }} before continuing:</strong>
            <ul>
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    </div>
@endif
