@php $cur = setting('store.currencySymbol', 'Rs'); @endphp
<div>
    <div class="a-head"><p>Coupons apply to orderable cart items (not quote items). Usage is counted when an order is placed.</p></div>
    <div class="panel">
        @if ($discounts->isEmpty())
            <div class="panel__body"><x-empty-state icon="percent" title="No coupons yet"><button type="button" class="btn btn--dark btn--sm" wire:click="create">Create a coupon</button></x-empty-state></div>
        @else
            <div class="table-wrap"><table class="table a-table a-table--stack">
                <caption class="sr-only">Coupons</caption>
                <thead><tr><th scope="col">Code</th><th scope="col">Discount</th><th scope="col">Minimum</th><th scope="col">Usage</th><th scope="col">Expires</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($discounts as $d)
                        @php [$tone, $label] = $d->stateBadge(); @endphp
                        <tr wire:key="d-{{ $d->id }}">
                            <td class="cell-main" data-label="Code"><span class="kbd">{{ $d->code }}</span><span class="sub">{{ $d->description }}</span></td>
                            <td data-label="Discount"><strong>{{ $d->type->value === 'percent' ? fmt_number($d->value).'%' : money($d->value) }}</strong></td>
                            <td data-label="Minimum">{{ (float) $d->min_subtotal ? money($d->min_subtotal) : '—' }}</td>
                            <td data-label="Usage">{{ $d->usage_count }}{{ $d->usage_limit ? ' / '.$d->usage_limit : '' }}</td>
                            <td data-label="Expires">{{ $d->expires_at?->format('j M Y') ?? 'Never' }}</td>
                            <td data-label="Status"><span class="badge badge--{{ $tone }}">{{ $label }}</span></td>
                            <td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap">
                                <button type="button" class="btn btn--ghost btn--sm" wire:click="toggle({{ $d->id }})">{{ $d->active ? 'Deactivate' : 'Activate' }}</button>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="edit({{ $d->id }})" aria-label="Edit {{ $d->code }}"><x-icon name="edit" /></button>
                                <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="delete({{ $d->id }})" wire:confirm="Delete this coupon? Customers will no longer be able to use it." aria-label="Delete {{ $d->code }}"><x-icon name="trash" /></button>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>

    @if ($editing)
        <x-admin.modal :title="$editId ? 'Edit coupon' : 'New coupon'" close="close">
            <form id="d-form" wire:submit="save" novalidate>
                <div class="field-row">
                    <div class="field @error('f.code') is-invalid @enderror"><label class="label" for="d-code">Code <span class="req">*</span></label><input class="input" id="d-code" wire:model="f.code" style="text-transform:uppercase" autocomplete="off">@error('f.code')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    <div class="field"><label class="label" for="d-type">Type</label><select class="select" id="d-type" wire:model.live="f.type"><option value="percent">Percentage</option><option value="fixed">Fixed amount</option></select></div>
                </div>
                <div class="field-row">
                    <div class="field @error('f.value') is-invalid @enderror"><label class="label" for="d-val">Value {{ $f['type'] === 'percent' ? '(%)' : '('.$cur.')' }} <span class="req">*</span></label><input class="input" id="d-val" type="number" min="1" step="any" wire:model="f.value">@error('f.value')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    <div class="field @error('f.min_subtotal') is-invalid @enderror"><label class="label" for="d-min">Minimum subtotal ({{ $cur }})</label><input class="input" id="d-min" type="number" min="0" wire:model="f.min_subtotal">@error('f.min_subtotal')<p class="error-msg">{{ $message }}</p>@enderror</div>
                </div>
                <div class="field-row">
                    <div class="field @error('f.expires_at') is-invalid @enderror"><label class="label" for="d-exp">Expires <span class="opt">last valid day</span></label><input class="input" id="d-exp" type="date" wire:model="f.expires_at">@error('f.expires_at')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    <div class="field @error('f.usage_limit') is-invalid @enderror"><label class="label" for="d-lim">Usage limit <span class="opt">optional</span></label><input class="input" id="d-lim" type="number" min="1" wire:model="f.usage_limit">@error('f.usage_limit')<p class="error-msg">{{ $message }}</p>@enderror</div>
                </div>
                <div class="field"><label class="label" for="d-desc">Internal description</label><input class="input" id="d-desc" wire:model="f.description"></div>
                <label class="check mt-2"><input type="checkbox" wire:model="f.active"><span>Active</span></label>
            </form>
            <x-slot:footer>
                <button type="button" class="btn btn--ghost" wire:click="close">Cancel</button>
                <button type="submit" form="d-form" class="btn btn--primary" wire:loading.attr="disabled">Save coupon</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
