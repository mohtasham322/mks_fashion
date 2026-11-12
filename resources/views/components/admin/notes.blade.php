{{-- Internal staff notes (newest first) --}}
@props(['notes'])
@forelse ($notes->sortByDesc('created_at') as $n)
    <div class="note"><div class="note__meta">{{ $n->author_name ?? 'Staff' }} · {{ $n->created_at->format('j M Y, g:i a') }}</div>{{ $n->body }}</div>
@empty
    <p class="small muted mb-0">No internal notes yet.</p>
@endforelse
