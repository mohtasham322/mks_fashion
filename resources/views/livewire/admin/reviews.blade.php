<div>
    <div class="a-head"><p>Reviews show on the product page and as stars on product cards. Reviews written by buyers stay hidden until you publish them.</p></div>

    <div class="toolbar">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="rv-q">Search reviews</label><input class="input" id="rv-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Name, product, review text…"></div>
        <label class="sr-only" for="rv-product">Product</label>
        <select class="select" id="rv-product" wire:model.live="product">
            <option value="">All products</option>
            @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
        </select>
        <label class="sr-only" for="rv-rating">Rating</label>
        <select class="select" id="rv-rating" wire:model.live="rating">
            <option value="">All ratings</option>
            @for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>@endfor
        </select>
        <div class="cat-tabs" style="margin:0" role="toolbar" aria-label="Filter by status">
            @foreach ([['', 'All'], ['pending', 'Awaiting approval'], ['published', 'Published']] as [$k, $l])
                <button type="button" class="cat-tab" wire:click="$set('status', '{{ $k }}')" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $l }} ({{ $counts[$k] }})</button>
            @endforeach
        </div>
    </div>

    <div class="panel">
        @if ($reviews->isEmpty())
            <div class="panel__body"><x-empty-state icon="star" title="No reviews here" text="Add a review for any product, or wait for buyers to write one on the product page."><button type="button" class="btn btn--dark btn--sm" wire:click="create">Add a review</button></x-empty-state></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Product reviews</caption>
                <thead><tr><th scope="col">Review</th><th scope="col">Product</th><th scope="col">Rating</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($reviews as $r)
                        <tr wire:key="rv-{{ $r->id }}">
                            <td class="cell-main" data-label="Review" style="max-width:420px">
                                <strong>{{ $r->name }}</strong>
                                @if ($r->verified)<span class="badge badge--success">Verified</span>@endif
                                @if ($r->source === 'customer')<span class="badge badge--info">From buyer</span>@endif
                                <span class="sub">@if ($r->title)<strong>{{ $r->title }}</strong> — @endif{{ \Illuminate\Support\Str::limit($r->body, 140) }}</span>
                                @if ($r->email)<span class="sub">{{ $r->email }}</span>@endif
                            </td>
                            <td data-label="Product">@if ($r->product)<a href="{{ route('product', $r->product) }}#reviews" target="_blank" rel="noopener">{{ $r->product->name }}</a>@else — @endif</td>
                            <td data-label="Rating"><x-rating-stars :value="$r->rating" size="sm" /></td>
                            <td data-label="Date">{{ $r->reviewed_on->format('j M Y') }}</td>
                            <td data-label="Status"><span class="badge badge--{{ $r->published ? 'success' : 'warn' }}">{{ $r->published ? 'Published' : 'Awaiting approval' }}</span></td>
                            <td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap">
                                <button type="button" class="btn btn--ghost btn--sm" wire:click="toggle({{ $r->id }})">{{ $r->published ? 'Unpublish' : 'Publish' }}</button>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="edit({{ $r->id }})" aria-label="Edit review by {{ $r->name }}"><x-icon name="edit" /></button>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="delete({{ $r->id }})" wire:confirm="Delete this review? This can’t be undone." aria-label="Delete review by {{ $r->name }}"><x-icon name="trash" /></button>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="panel__body">{{ $reviews->links('partials.admin-pagination') }}</div>
        @endif
    </div>

    @if ($editing)
        <x-admin.modal :title="$editId ? 'Edit review' : 'Add review'" close="close">
            <form id="rv-form" wire:submit="save" novalidate>
                <div class="field @error('f.product_id') is-invalid @enderror">
                    <label class="label" for="rv-f-product">Product <span class="req">*</span></label>
                    <input class="input input--sm mb-1" type="search" wire:model.live.debounce.250ms="productSearch" placeholder="Type to filter products…" aria-label="Filter products">
                    <select class="select" id="rv-f-product" wire:model="f.product_id">
                        <option value="">Choose a product…</option>
                        @foreach ($choices as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                    </select>
                    @error('f.product_id')<p class="error-msg">{{ $message }}</p>@enderror
                </div>
                <div class="field-row">
                    <div class="field @error('f.name') is-invalid @enderror"><label class="label" for="rv-f-name">Reviewer name <span class="req">*</span></label><input class="input" id="rv-f-name" wire:model="f.name" maxlength="100">@error('f.name')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    <div class="field @error('f.reviewed_on') is-invalid @enderror"><label class="label" for="rv-f-date">Review date <span class="req">*</span></label><input class="input" id="rv-f-date" type="date" max="{{ now()->toDateString() }}" wire:model="f.reviewed_on">@error('f.reviewed_on')<p class="error-msg">{{ $message }}</p>@enderror</div>
                </div>
                <fieldset class="field @error('f.rating') is-invalid @enderror">
                    <legend class="label">Star rating <span class="req">*</span></legend>
                    <div class="star-input" role="radiogroup" aria-label="Star rating">
                        @for ($i = 1; $i <= 5; $i++)
                            <button type="button" class="star-input__star @if ((int) $f['rating'] >= $i) is-on @endif" wire:click="setRating({{ $i }})" role="radio" aria-checked="{{ (int) $f['rating'] === $i ? 'true' : 'false' }}" aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }}"><x-icon name="star" /></button>
                        @endfor
                        <span class="star-input__text small muted">{{ (int) $f['rating'] }} / 5</span>
                    </div>
                    @error('f.rating')<p class="error-msg">{{ $message }}</p>@enderror
                </fieldset>
                <div class="field @error('f.title') is-invalid @enderror"><label class="label" for="rv-f-title">Title <span class="opt">optional</span></label><input class="input" id="rv-f-title" wire:model="f.title" maxlength="120">@error('f.title')<p class="error-msg">{{ $message }}</p>@enderror</div>
                <div class="field @error('f.body') is-invalid @enderror"><label class="label" for="rv-f-body">Review <span class="req">*</span></label><textarea class="textarea" id="rv-f-body" wire:model="f.body" maxlength="2000"></textarea>@error('f.body')<p class="error-msg">{{ $message }}</p>@enderror</div>
                <div class="row mt-2" style="gap:18px">
                    <label class="check"><input type="checkbox" wire:model="f.verified"><span>Show “Verified buyer” badge</span></label>
                    <label class="check"><input type="checkbox" wire:model="f.published"><span>Published (visible on the product page)</span></label>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" class="btn btn--ghost" wire:click="close">Cancel</button>
                <button type="submit" form="rv-form" class="btn btn--primary" wire:loading.attr="disabled">Save review</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
