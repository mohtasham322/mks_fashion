@php use App\Support\Mockup; use App\Support\PrivateFiles; @endphp
<x-account-shell active="designs" title="Saved designs">
    <div class="row row--between"><h1 class="h2 mb-0" style="font-size:1.8rem">Saved designs</h1><a class="btn btn--dark btn--sm" href="{{ route('customize', ['path' => 'garment']) }}">New design</a></div>
    <p class="muted">Designs you save in the builder appear here.</p>
    @if ($designs->isNotEmpty())
        <div class="product-grid">
            @foreach ($designs as $d)
                @php
                    $s = $d->state ?? [];
                    $art = [];
                    foreach ($s['art'] ?? [] as $a => $f) {
                        if ($src = PrivateFiles::previewUrl($f['path'] ?? null)) {
                            $art[$a] = ['src' => $src, 'scale' => ($f['scalePct'] ?? 90) / 100, 'offsetY' => (int) ($f['offsetY'] ?? 0)];
                        }
                    }
                    $m = $s['mockup'] ?? [];
                    $qty = \App\Services\Pricing\PricingService::totalQty($s['config'] ?? []);
                @endphp
                <article class="pcard">
                    <div class="pcard__media">{!! Mockup::render(['kind' => $m['kind'] ?? 'tee', 'color' => $m['color'] ?? 'white', 'art' => $art, 'label' => $d->name]) !!}</div>
                    <div class="pcard__body">
                        <span class="pcard__cat">{{ $d->product?->name ?? 'Product no longer available' }}</span>
                        <h2 class="pcard__name" style="font-size:.95rem">{{ $d->name }}</h2>
                        <p class="small muted mb-0">Updated {{ $d->updated_at->diffForHumans() }}{{ $qty ? ' · '.plural($qty, 'piece') : '' }}</p>
                        <div class="row mt-1" style="gap:6px">
                            <a class="btn btn--dark btn--sm" href="{{ route('customize', ['path' => 'garment', 'design' => $d->id]) }}">Open</a>
                            <a class="btn btn--outline btn--sm" href="{{ route('bulk-order', ['design' => $d->id]) }}">Quote</a>
                            <form method="POST" action="{{ route('account.designs.delete', $d) }}" x-data @submit="if (! confirm('Delete this saved design?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn--ghost btn--sm btn--icon" aria-label="Delete {{ $d->name }}"><x-icon name="trash" /></button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <x-empty-state icon="save" title="No saved designs yet" text="Use “Save design” in the builder to keep a design and come back to it later.">
            <a class="btn btn--primary" href="{{ route('customize', ['path' => 'garment']) }}">Open the builder</a>
        </x-empty-state>
    @endif
</x-account-shell>
