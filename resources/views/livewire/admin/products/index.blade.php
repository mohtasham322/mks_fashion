@php use App\Enums\CatalogStatus; use App\Support\Mockup; @endphp
<div>
    <div class="toolbar">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="p-q">Search products</label><input class="input" id="p-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Search products…"></div>
        <label class="sr-only" for="p-cat">Category</label>
        <select class="select" id="p-cat" wire:model.live="cat"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <label class="sr-only" for="p-type">Type</label>
        <select class="select" id="p-type" wire:model.live="type"><option value="">Custom &amp; standard</option><option value="custom">Custom print</option><option value="standard">Standard</option></select>
        <label class="sr-only" for="p-status">Status</label>
        <select class="select" id="p-status" wire:model.live="status">@foreach (CatalogStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach<option value="">All statuses</option></select>
    </div>
    <p class="small muted" role="status">{{ plural($products->total(), 'product') }}</p>
    <div class="panel">
        @if ($products->isEmpty())
            <div class="panel__body"><x-empty-state icon="shirt" title="No products match" text="Try a different filter, or add a product."><a class="btn btn--dark btn--sm" href="{{ route('admin.products.create') }}">Add product</a></x-empty-state></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Products</caption>
                <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Type</th><th scope="col">Variants</th><th scope="col">Stock</th><th scope="col" class="num">Price</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($products as $p)
                        @php
                            $archived = $p->status === CatalogStatus::Archived;
                            $variants = collect([
                                $p->colors->count() ? $p->colors->count().' colours' : null,
                                count($p->sizes ?? []) ? count($p->sizes).' sizes' : null,
                                collect($p->options ?? [])->map(fn ($o) => count($o['values'] ?? []).' '.\Illuminate\Support\Str::lower($o['label'] ?? ''))->implode(', ') ?: null,
                            ])->filter()->implode(' · ');
                        @endphp
                        <tr wire:key="p-{{ $p->id }}" @class(['is-muted' => $p->status !== CatalogStatus::Active])>
                            <td class="cell-main" data-label="Product"><div class="cell-flex"><span class="thumb @if ($thumb = $p->mainPhotoUrl()) thumb--photo @endif">@if ($thumb)<img src="{{ $thumb }}" alt="" loading="lazy">@else{!! Mockup::render(Mockup::forProduct($p)) !!}@endif</span><div><a class="strong" href="{{ route('admin.products.edit', $p) }}">{{ $p->name }}</a><span class="sub">/{{ $p->slug }}@if ($p->featured) · ★ featured @endif</span></div></div></td>
                            <td data-label="Category">{{ $p->category?->name ?? '—' }}</td>
                            <td data-label="Type"><x-type-badge :type="$p->purchase_type" /></td>
                            <td data-label="Variants">{{ $variants ?: '—' }}</td>
                            <td data-label="Stock"><x-stock-badge :status="$p->stockStatus(null, $threshold)" />@if ($p->stock_total)<span class="sub">{{ fmt_number($p->stock_total) }} units{{ $p->purchase_type->value === 'custom' ? ' (blanks)' : '' }}</span>@endif</td>
                            <td class="num" data-label="Price">{{ money($p->base_price) }}@if ($p->onSale())<br><s class="small muted">{{ money($p->compare_at_price) }}</s> <span class="badge badge--sale">{{ \App\Models\Product::percentOff((float) $p->compare_at_price, (float) $p->base_price) }}% off</span>@endif</td>
                            <td data-label="Status"><x-status-badge :status="$p->status" /></td>
                            <td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap">
                                <a class="btn btn--ghost btn--icon btn--sm" href="{{ route('admin.products.edit', $p) }}" aria-label="Edit {{ $p->name }}"><x-icon name="edit" /></a>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="duplicate({{ $p->id }})" aria-label="Duplicate {{ $p->name }}"><x-icon name="copy" /></button>
                                @if ($archived)
                                    <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="setArchived({{ $p->id }}, false)" wire:confirm="Restore this product? It will be visible on the storefront again." aria-label="Restore {{ $p->name }}"><x-icon name="refresh" /></button>
                                @else
                                    <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="setArchived({{ $p->id }}, true)" wire:confirm="Archive this product? Archived products are hidden from the storefront but kept for past orders." aria-label="Archive {{ $p->name }}"><x-icon name="archive" /></button>
                                @endif
                                <a class="btn btn--ghost btn--icon btn--sm" href="{{ route('product', $p) }}" target="_blank" rel="noopener" aria-label="View {{ $p->name }} on storefront (opens new tab)"><x-icon name="external" /></a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="panel__body">{{ $products->links('partials.admin-pagination') }}</div>
        @endif
    </div>
</div>
