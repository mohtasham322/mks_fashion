@php use App\Enums\CatalogStatus; use App\Support\Mockup; use App\Livewire\Admin\Categories; use App\Livewire\Admin\Products\Edit as PE; @endphp
<div>
    <div class="a-head"><p>Categories drive the shop navigation, category pages and footer links. Hidden categories stay off the storefront.</p></div>
    <div class="panel">
        @if ($categories->isEmpty())
            <div class="panel__body"><x-empty-state icon="grid" title="No categories yet" text="Add a category to start grouping products."><button type="button" class="btn btn--dark btn--sm" wire:click="create">Add category</button></x-empty-state></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Categories</caption>
                <thead><tr><th scope="col">Order</th><th scope="col">Category</th><th scope="col">Type</th><th scope="col" class="num">Products</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($categories as $i => $c)
                        @php $visible = $c->status === CatalogStatus::Active; @endphp
                        <tr wire:key="cat-{{ $c->id }}" @class(['is-muted' => ! $visible])>
                            <td data-label="Order"><div class="row" style="gap:2px;flex-wrap:nowrap">
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="move({{ $c->id }}, -1)" aria-label="Move {{ $c->name }} up" @disabled($i === 0)><x-icon name="arrow-up" /></button>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="move({{ $c->id }}, 1)" aria-label="Move {{ $c->name }} down" @disabled($i === $categories->count() - 1)><x-icon name="arrow-down" /></button>
                            </div></td>
                            <td class="cell-main" data-label="Category"><div class="cell-flex"><span class="thumb">{!! Mockup::render(Mockup::forCategory($c)) !!}</span><div><button type="button" class="link-btn strong" wire:click="edit({{ $c->id }})">{{ $c->name }}</button><span class="sub">/{{ $c->slug }} · {{ $c->summary }}</span></div></div></td>
                            <td data-label="Type"><x-type-badge :type="$c->purchase_type" /></td>
                            <td class="num" data-label="Products"><a href="{{ route('admin.products', ['cat' => $c->id, 'status' => '']) }}">{{ $c->products_count }}</a></td>
                            <td data-label="Status"><button type="button" class="badge badge--{{ $visible ? 'success' : 'muted' }}" style="border:0;cursor:pointer" wire:click="toggle({{ $c->id }})" aria-label="{{ $visible ? 'Visible — click to hide' : 'Hidden — click to show' }}">{{ $visible ? 'Visible' : 'Hidden' }}</button></td>
                            <td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap">
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="edit({{ $c->id }})" aria-label="Edit {{ $c->name }}"><x-icon name="edit" /></button>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="delete({{ $c->id }})" wire:confirm="Delete this category? Only empty categories can be deleted." aria-label="Delete {{ $c->name }}"><x-icon name="trash" /></button>
                                <a class="btn btn--ghost btn--icon btn--sm" href="{{ route('category', $c) }}" target="_blank" rel="noopener" aria-label="View {{ $c->name }} on storefront (opens new tab)"><x-icon name="external" /></a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>

    @if ($editing)
        <x-admin.modal :title="$editId ? 'Edit category' : 'Add category'" close="close" size="lg">
            <form id="cat-form" wire:submit="save" novalidate>
                <div class="field-row">
                    <div class="field @error('f.name') is-invalid @enderror"><label class="label" for="cf-name">Name <span class="req">*</span></label><input class="input" id="cf-name" wire:model="f.name">@error('f.name')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    <div class="field @error('f.slug') is-invalid @enderror"><label class="label" for="cf-slug">Slug</label><input class="input" id="cf-slug" wire:model="f.slug" placeholder="auto from name">@error('f.slug')<p class="error-msg">{{ $message }}</p>@enderror</div>
                </div>
                <div class="field @error('f.summary') is-invalid @enderror"><label class="label" for="cf-sum">Short summary <span class="req">*</span></label><input class="input" id="cf-sum" maxlength="140" wire:model="f.summary">@error('f.summary')<p class="error-msg">{{ $message }}</p>@enderror</div>
                <div class="field"><label class="label" for="cf-intro">Category page introduction</label><textarea class="textarea" id="cf-intro" wire:model="f.intro"></textarea></div>
                <div class="field-row field-row--3">
                    <div class="field"><label class="label" for="cf-type">Main purchase path</label><select class="select" id="cf-type" wire:model="f.purchase_type"><option value="custom">Custom print</option><option value="standard">Ready to buy</option></select></div>
                    <div class="field"><label class="label" for="cf-status">Visibility</label><select class="select" id="cf-status" wire:model="f.status"><option value="active">Visible</option><option value="draft">Hidden</option></select></div>
                    <div class="field"><label class="label" for="cf-icon">Icon</label><select class="select" id="cf-icon" wire:model="f.icon">@foreach (Categories::ICONS as $ic)<option>{{ $ic }}</option>@endforeach</select></div>
                </div>
                <div class="field"><label class="label" for="cf-mock">Hero mockup</label><select class="select" id="cf-mock" wire:model="f.mockup">@foreach (PE::MOCKUPS as $k)<option>{{ $k }}</option>@endforeach</select></div>
            </form>
            <x-slot:footer>
                <button type="button" class="btn btn--ghost" wire:click="close">Cancel</button>
                <button type="submit" form="cat-form" class="btn btn--primary" wire:loading.attr="disabled">Save category</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
