@php
    use App\Enums\OrderStatus;
    use App\Enums\PaymentStatus;
    use App\Support\LineFormatter as LF;
@endphp
<div>
    <div class="a-head">
        <dl class="status-trio">
            <div><dt>Production</dt><dd><x-status-badge :status="$order->status" /></dd></div>
            <div><dt>Artwork approval</dt><dd><x-status-badge :status="$order->artworkSummary()" /></dd></div>
            <div><dt>Payment</dt><dd><x-status-badge :status="$order->payment_status" /></dd></div>
        </dl>
        <p>Placed {{ $order->created_at->format('j M Y, g:i a') }}</p>
    </div>

    <section class="panel mb-2">
        <div class="panel__head"><h2>Production summary</h2><a class="small" href="{{ route('admin.production', ['q' => $order->number, 'status' => 'all']) }}">Open in production jobs</a></div>
        <div class="panel__body"><x-admin.production :summary="$order->productionSummary()" /><p class="help mt-1 mb-0">Garments, transfer pieces and printing length are counted separately. Print-only lines never use garment stock.</p></div>
    </section>

    <div class="detail">
        <div>
            <section class="panel">
                <div class="panel__head"><h2>Items</h2><span class="small muted">{{ plural($order->items->count(), 'line') }}</span></div>
                @foreach ($order->items as $i)
                    @php [$tone, $icon, $label] = LF::typeBadge($i); @endphp
                    <div class="panel__body" style="border-bottom:1px solid var(--line-2)" wire:key="oi-{{ $i->id }}">
                        <div class="cell-flex" style="align-items:flex-start">
                            <x-admin.thumb :mockup="$i->mockup" />
                            <div style="flex:1;min-width:0">
                                <div class="row row--between"><strong>{{ $i->name }}</strong><strong>{{ money($i->line_total) }}</strong></div>
                                <div class="row mb-1" style="gap:6px"><span class="badge badge--{{ $tone }}"><x-icon :name="$icon" />{{ $label }}</span>@if ($i->requires_artwork_approval)<x-status-badge :status="$i->artworkSummary()" />@endif</div>
                                <p class="small muted mb-1">{{ LF::qtyText($i) }} · {{ LF::unitPriceText($i) }}{{ $i->quote_id ? ' · from a quote' : '' }}</p>
                                <details class="mb-1"><summary class="small"><strong>Print specification</strong></summary>
                                    <table class="table spec-table table--compact"><tbody>@foreach (LF::specRows($i) as [$l, $v])<tr><th scope="row">{{ $l }}</th><td>{{ $v }}</td></tr>@endforeach</tbody></table>
                                </details>
                                @if ($i->notes)<p class="small mb-1"><strong>Customer note:</strong> {{ $i->notes }}</p>@endif
                                @if ($i->artwork->isNotEmpty())
                                    <div class="row" style="gap:6px">
                                        @foreach ($i->artwork as $a)
                                            <a class="badge badge--{{ $a->status->tone() }}" href="{{ route('admin.artwork', ['id' => $a->id]) }}"><x-icon name="image" />{{ LF::artworkLabel($a->only(['kind', 'design_name', 'width', 'height', 'dim_unit', 'qty', 'area'])) }}: {{ $a->status->label() }}</a>
                                        @endforeach
                                    </div>
                                @elseif ($i->purchase_type->value === 'custom')
                                    <span class="badge badge--muted">No artwork record</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="panel__body">
                    <div class="summary-line"><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
                    @if ((float) $order->discount_total)<div class="summary-line summary-line--discount"><span>Discount {{ $order->coupon_code }}</span><span>− {{ money($order->discount_total) }}</span></div>@endif
                    <div class="summary-line"><span>{{ $shipping?->label ?? 'Delivery' }}</span><span>{{ money($order->shipping_total) }}</span></div>
                    <div class="summary-total"><span>Total</span><strong>{{ money($order->total) }}</strong></div>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Internal notes</h2><span class="small muted">Visible to staff only</span></div>
                <div class="panel__body">
                    <form wire:submit="addNote" novalidate>
                        <div class="field @error('note') is-invalid @enderror"><label class="label" for="note">Add a note</label><textarea class="textarea" id="note" wire:model="note" style="min-height:80px" placeholder="E.g. printed on press 2, packed in 3 bags…"></textarea>@error('note')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <button class="btn btn--dark btn--sm mt-1" type="submit">Add note</button>
                    </form>
                    <div class="mt-2"><x-admin.notes :notes="$order->internalNotes" /></div>
                </div>
            </section>

            <section class="panel"><div class="panel__head"><h2>History</h2></div><div class="panel__body"><x-admin.history :histories="$order->histories" :enum="OrderStatus::class" /></div></section>
        </div>

        <div>
            <section class="panel">
                <div class="panel__head"><h2>Production status</h2></div>
                <div class="panel__body">
                    <form wire:submit="updateStatus" novalidate>
                        <div class="field"><label class="label" for="new-status">Production / fulfilment</label>
                            <select class="select" id="new-status" wire:model="newStatus">@foreach (OrderStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></div>
                        <div class="field"><label class="label" for="st-note">Note for history <span class="opt">optional</span></label><input class="input" id="st-note" wire:model="statusNote"></div>
                        <label class="check mt-1"><input type="checkbox" wire:model="notify"><span>Notify customer</span></label>
                        <button class="btn btn--primary btn--block mt-2" type="submit" wire:loading.attr="disabled">Update status</button>
                    </form>
                    @if ($next)
                        <button type="button" class="btn btn--outline btn--block btn--sm mt-1" wire:click="quickNext">Quick: mark as {{ $next->label() }}</button>
                    @endif
                    @if ($pendingArt && ! in_array($order->status, [OrderStatus::InProduction, OrderStatus::Ready, OrderStatus::Shipped, OrderStatus::Delivered], true))
                        <p class="small mt-2 mb-0"><x-icon name="alert" class="icon--sm" /> {{ plural($pendingArt, 'artwork file') }} not yet approved — check before starting production.</p>
                    @endif
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Artwork approval</h2>@can('artwork')<a class="small" href="{{ route('admin.artwork') }}">Artwork queue</a>@endcan</div>
                <div class="panel__body">
                    @forelse ($order->artwork as $a)
                        <div class="summary-line"><a href="{{ route('admin.artwork', ['id' => $a->id]) }}" class="small">{{ LF::artworkLabel($a->only(['kind', 'design_name', 'width', 'height', 'dim_unit', 'qty', 'area'])) }}</a><x-status-badge :status="$a->status" /></div>
                    @empty
                        <p class="small muted mb-0">No artwork on this order.</p>
                    @endforelse
                    <p class="help mt-1 mb-0">Tracked separately from production and payment.</p>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Payment</h2></div>
                <div class="panel__body">
                    <p class="small mb-1">Method: <strong>{{ $order->payment_method->label() }}</strong></p>
                    <label class="label" for="pay">Payment status</label>
                    <select class="select" id="pay" wire:change="setPayment($event.target.value)">
                        @foreach (PaymentStatus::cases() as $s)<option value="{{ $s->value }}" @selected($order->payment_status === $s)>{{ $s->label() }}</option>@endforeach
                    </select>
                    <p class="help mt-1">Record payments received by cash or bank transfer. Nothing is charged online.</p>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Customer</h2>@if ($order->customer)@can('customers')<a class="small" href="{{ route('admin.customers.show', $order->customer) }}">Profile</a>@endcan @endif</div>
                <div class="panel__body">
                    <dl class="dl">
                        <dt>Name</dt><dd>{{ $order->contact['name'] ?? $order->customer?->name ?? '—' }}</dd>
                        <dt>Email</dt><dd>{{ $order->contact['email'] ?? $order->customer?->email ?? '—' }}</dd>
                        <dt>Phone</dt><dd>{{ $order->contact['phone'] ?? '—' }}</dd>
                        @if ($order->shipping_address)<dt>{{ $order->shipping_method === 'pickup' ? 'Address' : 'Ship to' }}</dt><dd>{{ $order->shipping_address['address'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }} {{ $order->shipping_address['postcode'] ?? '' }}</dd>@endif
                        <dt>Delivery</dt><dd>{{ $shipping?->label ?? $order->shipping_method }}</dd>
                    </dl>
                    @if ($order->customer_note)<div class="note mt-2"><div class="note__meta">Customer note</div>{{ $order->customer_note }}</div>@endif
                </div>
            </section>
        </div>
    </div>
</div>
