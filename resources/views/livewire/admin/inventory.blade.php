@php use App\Enums\StockStatus; use App\Support\Mockup; @endphp
<div>
    <div class="toolbar">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="i-q">Search</label><input class="input" id="i-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Product name…"></div>
        <div class="cat-tabs" style="margin:0" role="toolbar" aria-label="Stock filter">
            @foreach ([['all', 'All variants'], ['low', 'Low & out'], ['out', 'Out of stock']] as [$k, $l])
                <button type="button" class="cat-tab" wire:click="$set('filter', '{{ $k }}')" aria-pressed="{{ $filter === $k ? 'true' : 'false' }}" aria-current="{{ $filter === $k ? 'true' : 'false' }}">{{ $l }}</button>
            @endforeach
        </div>
        <label class="sr-only" for="i-type">Stock type</label>
        <select class="select" id="i-type" wire:model.live="type"><option value="">Sellable &amp; blanks</option><option value="standard">Sellable stock</option><option value="custom">Blank stock (custom)</option></select>
    </div>
    <p class="small muted" role="status">{{ plural($levels->total(), 'variant') }} · {{ fmt_number($units) }} units · low stock at ≤ {{ $th }}</p>
    <div class="panel">
        @if ($levels->isEmpty())
            <div class="panel__body"><x-empty-state icon="check-circle" :title="$filter === 'all' ? 'No tracked stock' : 'Nothing low on stock'" text="Stock is tracked per colour/size or option on each product (product editor → Inventory)." /></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Inventory</caption>
                <thead><tr><th scope="col">Product</th><th scope="col">Variant</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col" class="num">On hand</th><th scope="col">Adjust</th></tr></thead>
                <tbody>
                    @foreach ($levels as $l)
                        @php
                            $st = $l->qty <= 0 ? StockStatus::OutOfStock : ($l->qty <= $th ? StockStatus::LowStock : StockStatus::InStock);
                            $parts = explode('|', $l->variant_key);
                            $label = $labelFor($l);
                        @endphp
                        <tr wire:key="inv-{{ $l->id }}-{{ $l->qty }}">
                            <td class="cell-main" data-label="Product"><a class="strong" href="{{ route('admin.products.edit', ['product' => $l->product, 'tab' => 'inventory']) }}">{{ $l->product->name }}</a></td>
                            <td data-label="Variant">@if (count($parts) > 1)<span class="color-dot" style="background:{{ Mockup::hex($parts[0]) }}"></span> @endif{{ $label }}</td>
                            <td data-label="Type"><span class="small">{{ $l->product->purchase_type->value === 'custom' ? 'Blank (custom)' : 'Sellable' }}</span></td>
                            <td data-label="Status"><x-stock-badge :status="$st" /></td>
                            <td class="num" data-label="On hand"><label class="sr-only" for="inv-{{ $l->id }}">Stock for {{ $l->product->name }} {{ $label }}</label><input class="input input--sm stock-input{{ $l->qty <= 0 ? ' out' : ($l->qty <= $th ? ' low' : '') }}" type="number" min="0" id="inv-{{ $l->id }}" value="{{ $l->qty }}" x-data x-on:change="$wire.setQty({{ $l->id }}, $event.target.value)"></td>
                            <td data-label="Adjust"><div class="row" style="gap:4px;flex-wrap:nowrap">
                                <button type="button" class="btn btn--ghost btn--sm" wire:click="adjust({{ $l->id }}, -1)" aria-label="Remove 1 from {{ $label }}">−1</button>
                                <button type="button" class="btn btn--ghost btn--sm" wire:click="adjust({{ $l->id }}, 10)" aria-label="Add 10 to {{ $label }}">+10</button>
                                <button type="button" class="btn btn--ghost btn--sm" wire:click="adjust({{ $l->id }}, 50)" aria-label="Add 50 to {{ $label }}">+50</button>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="panel__body">{{ $levels->links('partials.admin-pagination') }}</div>
        @endif
    </div>
</div>
