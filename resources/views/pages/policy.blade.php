<x-layouts.app page="policy" :title="$page->title" :description="$page->subtitle">
    <x-page-hero :title="$page->title" :crumbs="[['Home', route('home')], ['Policies'], [$page->title]]">
        @if ($page->subtitle)<p>{{ $page->subtitle }}</p>@endif
    </x-page-hero>

    <div class="container policy-layout">
        <nav aria-label="Policies">
            <ul class="toc">
                @foreach ($pages as $p)
                    <li><a href="{{ route('policy', $p) }}" @if ($p->slug === $page->slug) aria-current="page" @endif>{{ $p->title }}</a></li>
                @endforeach
            </ul>
        </nav>
        <article class="prose">
            <p class="ph-note"><x-icon name="edit" class="icon--sm" />Page template — bracketed text is a placeholder for the MKS team. Last updated: {{ $page->updated_at?->format('j M Y') }}</p>
            {{-- Body is trusted HTML written by staff in the admin --}}
            {!! $page->body !!}
        </article>
    </div>
</x-layouts.app>
