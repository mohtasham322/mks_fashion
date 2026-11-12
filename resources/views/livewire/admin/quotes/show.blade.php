@php
    use App\Enums\QuoteStatus;
    use App\Support\LineFormatter as LF;
    use App\Support\PrivateFiles;
    use App\Services\Pricing\PrintPricingService as PP;
    $pcs = $quote->items->where('unit', '!=', 'm')->sum(fn ($i) => (float) $i->qty);
    $m = $quote->items->where('unit', 'm')->sum(fn ($i) => (float) $i->qty);
@endphp
<div>
    <div class="a-head">
        <div class="row" style="gap:8px">
            <x-status-badge :status="$quote->status" />
            @if ($quote->layout_review)<span class="badge badge--quote"><x-icon name="clipboard" />Layout review required</span>@endif
            <span class="small muted">Received {{ $quote->created_at->format('j M Y, g:i a') }} via {{ $quote->source }}</span>
        </div>
        @if ($quote->order)<a class="btn btn--dark btn--sm" href="{{ route('admin.orders.show', $quote->order) }}">View order {{ $quote->order->number }}</a>@endif
    </div>

    <div class="detail">
        <div>
            <section class="panel">
                <div class="panel__head"><h2>Requested items</h2><span class="small muted">{{ collect([$pcs ? fmt_number($pcs).' pcs' : null, $m ? PP::lengthText($m) : null])->filter()->implode(' · ') }}</span></div>
                @foreach ($quote->items as $i)
                    @php
                        $est = $estimates[$i->id] ?? null;
                        [$tone, $icon, $label] = LF::typeBadge($i);
                        $rw = $i->order_type === $meterType ? $pp->rollWidth($i->config['rollWidth'] ?? null) : null;
                    @endphp
                    <div class="panel__body" style="border-bottom:1px solid var(--line-2)" wire:key="qi-{{ $i->id }}">
                        <div class="cell-flex" style="align-items:flex-start">
                            <x-admin.thumb :mockup="$i->mockup" />
                            <div style="flex:1;min-width:0">
                                <strong>{{ $i->name }}</strong>
                                <div class="mb-1"><span class="badge badge--{{ $tone }}"><x-icon :name="$icon" />{{ $label }}</span></div>
                                @if (($i->config['method'] ?? null) === 'advise')<p class="small muted mb-1">Method: customer asked us to advise</p>@endif
                                @if ($i->product_id)
                                    <table class="table spec-table table--compact"><tbody>@foreach (LF::specRows($i) as [$l, $v])<tr><th scope="row">{{ $l }}</th><td>{{ $v }}</td></tr>@endforeach</tbody></table>
                                @elseif (! empty($i->config['notes']))
                                    <p class="small mb-1">{{ $i->config['notes'] }}</p>
                                @endif
                                @if (($i->config['artworkMode'] ?? null) === 'individual')
                                    <div class="alert alert--warn mt-1"><x-icon name="clipboard" /><span><strong>Layout review:</strong> arrange these designs at the {{ $rw ? fmt_qty($rw['widthCm']) : '' }} cm roll width, then enter the confirmed length on the “linear m” line of the draft quote.</span></div>
                                @endif
                                <p class="small mb-0"><strong>{{ $i->unit === 'm' && ! (float) $i->qty ? 'Length to be confirmed' : LF::qtyText($i) }}</strong>
                                    @if ($est && $est['valid'] && ($est['priced'] ?? true) && ! ($est['layoutReview'] ?? false)) · online estimate {{ money($est['total']) }}
                                    @elseif ($est && ($est['layoutReview'] ?? false)) · price after layout review @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="panel__body">
                    <h3 class="h4">Artwork</h3>
                    @if ($quote->files->isNotEmpty())
                        <div class="file-list">
                            @foreach ($quote->files as $f)
                                @php $prev = PrivateFiles::previewUrl($f->file_path); @endphp
                                <div class="file-item">
                                    <div class="file-item__thumb">@if ($prev)<img src="{{ $prev }}" alt="Preview of {{ $f->file_name }}">@else<x-icon name="file" />@endif</div>
                                    <div style="min-width:0;flex:1"><div class="file-item__name">@if ($f->file_path)<a href="{{ PrivateFiles::downloadUrl($f->file_path, $f->file_name) }}">{{ $f->file_name }}</a>@else{{ $f->file_name }}@endif</div>
                                        <div class="file-item__meta">{{ $f->design_name ? LF::artworkLabel($f->only(['kind', 'design_name', 'width', 'height', 'dim_unit', 'qty'])) : PrivateFiles::sizeText($f->file_size) }}</div></div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="small muted mb-0">No files attached.</p>
                    @endif
                    @if ($quote->instructions)<h3 class="h4 mt-2">Instructions</h3><p class="mb-0" style="white-space:pre-line">{{ $quote->instructions }}</p>@endif
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Draft quote</h2></div>
                <div class="panel__body">
                    <form wire:submit="saveDraft" novalidate>
                        <div class="table-wrap"><table class="table edit-table">
                            <caption class="sr-only">Quote lines</caption>
                            <thead><tr><th scope="col">Description</th><th scope="col" style="width:90px">Qty</th><th scope="col" style="width:110px">Unit</th><th scope="col" style="width:130px">Price ({{ setting('store.currencySymbol', 'Rs') }})</th><th scope="col" class="num" style="width:120px">Line total</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
                            <tbody>
                                @forelse ($lines as $n => $l)
                                    <tr wire:key="dl-{{ $n }}">
                                        <td><label class="sr-only" for="dl-l-{{ $n }}">Description line {{ $n + 1 }}</label><input class="input input--sm" id="dl-l-{{ $n }}" wire:model.blur="lines.{{ $n }}.label" @disabled($locked)></td>
                                        <td><label class="sr-only" for="dl-q-{{ $n }}">Quantity line {{ $n + 1 }}</label><input class="input input--sm" type="number" min="0" step="any" id="dl-q-{{ $n }}" wire:model.live.debounce.300ms="lines.{{ $n }}.qty" @disabled($locked)></td>
                                        <td><label class="sr-only" for="dl-ul-{{ $n }}">Unit line {{ $n + 1 }}</label><select class="select select--sm" id="dl-ul-{{ $n }}" wire:model="lines.{{ $n }}.unitLabel" @disabled($locked)><option value="">pcs</option><option value="linear m">linear m</option><option value="job">job / fee</option></select></td>
                                        <td><label class="sr-only" for="dl-u-{{ $n }}">Unit price line {{ $n + 1 }}</label><input class="input input--sm" type="number" min="0" step="any" id="dl-u-{{ $n }}" wire:model.live.debounce.300ms="lines.{{ $n }}.unit" @disabled($locked)></td>
                                        <td class="num">{{ money((float) $l['qty'] * (float) $l['unit']) }}</td>
                                        <td>@unless ($locked)<button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeLine({{ $n }})" aria-label="Remove line {{ $n + 1 }}"><x-icon name="trash" /></button>@endunless</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="muted">No lines yet — add one or prefill from online pricing.</td></tr>
                                @endforelse
                            </tbody>
                        </table></div>
                        @unless ($locked)
                            <div class="row mt-2"><button type="button" class="btn btn--outline btn--sm" wire:click="addLine"><x-icon name="plus" class="icon--sm" />Add line</button><button type="button" class="btn btn--ghost btn--sm" wire:click="prefill"><x-icon name="zap" class="icon--sm" />Prefill from online pricing</button></div>
                        @endunless
                        <div class="field-row field-row--3 mt-2">
                            <div class="field"><label class="label" for="d-disc">Discount ({{ setting('store.currencySymbol', 'Rs') }})</label><input class="input" type="number" min="0" id="d-disc" wire:model.live.debounce.300ms="discount" @disabled($locked)></div>
                            <div class="field"><label class="label" for="d-ship">Delivery ({{ setting('store.currencySymbol', 'Rs') }})</label><input class="input" type="number" min="0" id="d-ship" wire:model.live.debounce.300ms="shipping" @disabled($locked)></div>
                            <div class="field"><label class="label" for="d-valid">Valid for (days)</label><input class="input" type="number" min="1" id="d-valid" wire:model="validDays" @disabled($locked)></div>
                        </div>
                        <div class="field"><label class="label" for="d-msg">Message to customer</label><textarea class="textarea" id="d-msg" wire:model.blur="message" style="min-height:80px" @disabled($locked)></textarea></div>
                        <div class="summary-total"><span>Quote total<br><span class="small muted">Subtotal {{ money($sub) }}</span></span><strong>{{ money($total) }}</strong></div>
                        @unless ($locked)
                            <div class="row mt-2">
                                <button type="submit" class="btn btn--dark btn--sm" wire:loading.attr="disabled"><x-icon name="save" class="icon--sm" />Save draft</button>
                                <button type="button" class="btn btn--primary btn--sm" wire:click="send" wire:loading.attr="disabled"><x-icon name="mail" class="icon--sm" />{{ $quote->status === QuoteStatus::Quoted ? 'Re-send quote' : 'Send quote to customer' }}</button>
                            </div>
                        @endunless
                    </form>
                </div>
            </section>

            <section class="panel"><div class="panel__head"><h2>History</h2></div><div class="panel__body"><x-admin.history :histories="$quote->histories" :enum="QuoteStatus::class" /></div></section>
        </div>

        <div>
            <section class="panel">
                <div class="panel__head"><h2>Decision</h2></div>
                <div class="panel__body">
                    @if ($quote->status === QuoteStatus::New)
                        <button type="button" class="btn btn--outline btn--block btn--sm" wire:click="setStatus('reviewing')">Mark as in review</button>
                    @endif
                    @if (in_array($quote->status, [QuoteStatus::Quoted, QuoteStatus::Reviewing, QuoteStatus::New], true))
                        <button type="button" class="btn btn--dark btn--block btn--sm mt-1" wire:click="setStatus('accepted')"><x-icon name="check" class="icon--sm" />Approve / mark accepted</button>
                        @if ($rejecting)
                            <form class="mt-2" wire:submit="reject" novalidate>
                                <div class="field @error('reason') is-invalid @enderror"><label class="label" for="rej">Reason (shared with customer) <span class="req">*</span></label><textarea class="textarea" id="rej" wire:model="reason" placeholder="E.g. we can’t meet this deadline"></textarea>@error('reason')<p class="error-msg">{{ $message }}</p>@enderror</div>
                                <div class="row mt-1" style="gap:8px"><button type="submit" class="btn btn--danger btn--sm">Reject request</button><button type="button" class="btn btn--ghost btn--sm" wire:click="$set('rejecting', false)">Cancel</button></div>
                            </form>
                        @else
                            <button type="button" class="btn btn--danger btn--block btn--sm mt-1" wire:click="$set('rejecting', true)"><x-icon name="x" class="icon--sm" />Reject request</button>
                        @endif
                    @endif
                    @if ($canConvert)
                        @if ($confirmConvert)
                            <div class="alert alert--info mt-2"><x-icon name="info" /><div>This creates a confirmed order from the saved draft quote and moves quote artwork into the artwork queue.
                                <div class="row mt-1" style="gap:8px"><button type="button" class="btn btn--primary btn--sm" wire:click="convert" wire:loading.attr="disabled">Create order</button><button type="button" class="btn btn--ghost btn--sm" wire:click="$set('confirmConvert', false)">Cancel</button></div></div></div>
                        @else
                            <button type="button" class="btn btn--primary btn--block mt-2" wire:click="$set('confirmConvert', true)"><x-icon name="box" class="icon--sm" />Convert to order</button>
                        @endif
                    @elseif ($quote->status === QuoteStatus::Converted)
                        <p class="small mb-0">Converted to an order.</p>
                    @else
                        <p class="help mt-2 mb-0">Save a draft with at least one line to convert this quote to an order.</p>
                    @endif
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Customer</h2>@if ($quote->customer)@can('customers')<a class="small" href="{{ route('admin.customers.show', $quote->customer) }}">Profile</a>@endcan @endif</div>
                <div class="panel__body"><dl class="dl">
                    <dt>Name</dt><dd>{{ $quote->contact['name'] ?? '—' }}</dd>
                    @if (! empty($quote->contact['company']))<dt>Company</dt><dd>{{ $quote->contact['company'] }}</dd>@endif
                    <dt>Email</dt><dd>{{ $quote->contact['email'] ?? '—' }}</dd>
                    <dt>Phone</dt><dd>{{ $quote->contact['phone'] ?? '—' }}</dd>
                    <dt>City</dt><dd>{{ $quote->contact['city'] ?? '—' }}</dd>
                    <dt>Prefers</dt><dd>{{ $quote->contact['preferred'] ?? '—' }}</dd>
                    <dt>Needed by</dt><dd>{{ $quote->deadline?->format('j M Y') ?? '—' }}</dd>
                </dl></div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Internal notes</h2></div>
                <div class="panel__body">
                    <form wire:submit="addNote" novalidate>
                        <div class="field @error('note') is-invalid @enderror"><label class="label" for="qnote">Add a note</label><textarea class="textarea" id="qnote" wire:model="note" style="min-height:70px"></textarea>@error('note')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <button class="btn btn--dark btn--sm mt-1" type="submit">Add note</button>
                    </form>
                    <div class="mt-2"><x-admin.notes :notes="$quote->internalNotes" /></div>
                </div>
            </section>
        </div>
    </div>
</div>
