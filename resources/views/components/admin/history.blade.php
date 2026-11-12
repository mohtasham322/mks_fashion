{{-- Status history timeline (newest first). $histories: StatusHistory collection; $enum: status enum class --}}
@props(['histories', 'enum'])
<ol class="timeline">
    @forelse ($histories->sortByDesc('created_at')->values() as $i => $h)
        @php $s = $enum::tryFrom($h->status); @endphp
        <li class="{{ $i === 0 ? 'is-current' : 'is-done' }}">
            <strong>{{ $s?->label() ?? $h->status }}</strong>
            <time datetime="{{ $h->created_at->toIso8601String() }}">{{ $h->created_at->format('j M Y, g:i a') }}</time>
            <span class="muted small">· {{ $h->actor_name ?? 'System' }}</span>
            @if ($h->note)<br><span class="small">{{ $h->note }}</span>@endif
        </li>
    @empty
        <li><span class="muted small">No history yet.</span></li>
    @endforelse
</ol>
