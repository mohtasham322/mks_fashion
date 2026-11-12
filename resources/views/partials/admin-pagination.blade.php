{{-- Livewire pagination in the prototype's button styles. Usage: {{ $items->links('partials.admin-pagination') }} --}}
@if ($paginator->hasPages())
    <nav class="row row--between" role="navigation" aria-label="Pagination">
        <span class="small muted">Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
        <span class="row" style="gap:6px">
            <button type="button" class="btn btn--outline btn--sm" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" @disabled($paginator->onFirstPage())><x-icon name="chevron-left" class="icon--sm" />Previous</button>
            <span class="small">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
            <button type="button" class="btn btn--outline btn--sm" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" @disabled(! $paginator->hasMorePages())>Next<x-icon name="chevron-right" class="icon--sm" /></button>
        </span>
    </nav>
@endif
