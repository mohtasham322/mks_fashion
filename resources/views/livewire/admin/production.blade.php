@php
    use App\Enums\OrderStatus;
    use App\Support\LineFormatter as LF;
    use App\Services\Pricing\PrintPricingService as PP;
@endphp
<div>
    <div class="a-head"><p>Each card is one order line with the exact specification to print. Changing production status updates the whole order.</p></div>
    <div class="toolbar">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="pj-q">Search jobs</label><input class="input" id="pj-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Order #, customer, item…"></div>
        <label class="sr-only" for="pj-type">Work type</label>
        <select class="select" id="pj-type" wire:model.live="type"><option value="">All work</option>@foreach (\App\Livewire\Admin\Production::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <label class="sr-only" for="pj-status">Production status</label>
        <select class="select" id="pj-status" wire:model.live="status">
            <option value="open">Open (not yet dispatched)</option><option value="all">All statuses</option>
            @foreach (OrderStatus::cases() as $s)@continue($s === OrderStatus::Cancelled)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    <div class="kpis">
        @foreach ([['shirt', 'Garments to print', fmt_number($summary['garmentPcs']).' pcs'], ['layers', 'Transfers / stickers', fmt_number($summary['transferPcs']).' pcs'], ['ruler', 'Printing length', PP::lengthText($summary['meters'])], ['palette', 'Other printed items', fmt_number($summary['otherCustomPcs']).' pcs'], ['tag', 'Ready-made to pick', fmt_number($summary['readyPcs']).' pcs'], ['clipboard', 'Quoted jobs', (string) $summary['quotedJobs']]] as [$icon, $label, $val])
            <div class="kpi"><div class="kpi__label"><x-icon :name="$icon" />{{ $label }}</div><div class="kpi__value" style="font-size:1.25rem">{{ $val }}</div></div>
        @endforeach
    </div>

    <div aria-live="polite">
        @if ($jobs->isEmpty())
            <x-empty-state icon="printer" title="No jobs match" text="Try “All statuses” or another work type." />
        @endif
        @foreach (\App\Livewire\Admin\Production::TYPES as $typeKey => $typeLabel)
            @continue(! $jobs->has($typeKey))
            <section class="mt-3" aria-labelledby="pj-g-{{ $typeKey }}">
                <h2 class="h4" id="pj-g-{{ $typeKey }}">{{ $typeLabel }} <span class="badge badge--muted">{{ $jobs[$typeKey]->count() }}</span></h2>
                @foreach ($jobs[$typeKey] as $i)
                    @php
                        $o = $i->order;
                        $art = $i->artworkSummary();
                        $ready = in_array($art->value, ['approved', 'not_required'], true);
                        [$tone, $icon, $label] = LF::typeBadge($i);
                        $title = $i->order_type->value === 'transfer' && ! empty($i->config['design']['name']) ? $i->config['design']['name'] : $i->name;
                    @endphp
                    <article class="panel job-card" wire:key="job-{{ $i->id }}">
                        <div class="panel__head">
                            <div class="cell-flex"><x-admin.thumb :mockup="$i->mockup" />
                                <div><a class="strong" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a> <span class="small muted">· {{ $o->customer?->name }} · {{ $o->created_at->diffForHumans() }}</span><br><strong>{{ $title }} — {{ LF::qtyText($i) }}</strong></div>
                            </div>
                            <span class="badge badge--{{ $tone }}"><x-icon :name="$icon" />{{ $label }}</span>
                        </div>
                        <div class="panel__body">
                            <dl class="status-trio mt-0">
                                <div><dt>Production</dt><dd>
                                    <label class="sr-only" for="pj-st-{{ $i->id }}">Production status for {{ $o->number }}</label>
                                    <select class="select select--sm" id="pj-st-{{ $i->id }}" wire:change="setStatus({{ $o->id }}, $event.target.value)">@foreach (OrderStatus::cases() as $s)<option value="{{ $s->value }}" @selected($o->status === $s)>{{ $s->label() }}</option>@endforeach</select>
                                </dd></div>
                                <div><dt>Artwork approval</dt><dd><x-status-badge :status="$art" /></dd></div>
                                <div><dt>Payment</dt><dd><x-status-badge :status="$o->payment_status" /></dd></div>
                            </dl>
                            @if (! $ready && in_array($o->status, [OrderStatus::Confirmed, OrderStatus::PendingReview], true))
                                <p class="small mb-1"><x-icon name="alert" class="icon--sm" /> Artwork not approved yet — hold before printing.</p>
                            @endif
                            <div class="a-grid a-grid--even mt-1">
                                <div>
                                    <h3 class="h4">Specification</h3>
                                    <table class="table spec-table table--compact"><tbody>@foreach (LF::specRows($i) as [$l, $v])<tr><th scope="row">{{ $l }}</th><td>{{ $v }}</td></tr>@endforeach</tbody></table>
                                    @if ($i->notes)<div class="note mt-1"><div class="note__meta">Customer note</div>{{ $i->notes }}</div>@endif
                                </div>
                                <div>
                                    <h3 class="h4">Artwork files</h3>
                                    @if ($i->artwork->isNotEmpty())
                                        <table class="table table--compact"><caption class="sr-only">Artwork files</caption>
                                            <thead><tr><th scope="col">Artwork</th><th scope="col">File</th><th scope="col">Approval</th></tr></thead>
                                            <tbody>@foreach ($i->artwork as $a)
                                                <tr><td>{{ LF::artworkLabel($a->only(['kind', 'design_name', 'width', 'height', 'dim_unit', 'qty', 'area'])) }}</td>
                                                    <td class="small">@if ($a->file_path)<a href="{{ \App\Support\PrivateFiles::downloadUrl($a->file_path, $a->file_name) }}">{{ $a->file_name }}</a>@else<a href="{{ route('admin.artwork', ['id' => $a->id]) }}">Awaiting upload</a>@endif</td>
                                                    <td><x-status-badge :status="$a->status" /></td></tr>
                                            @endforeach</tbody>
                                        </table>
                                    @else
                                        <p class="small muted mb-0">{{ $i->requires_artwork_approval ? 'No artwork record yet.' : 'No artwork — ready-made item.' }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endforeach
    </div>
</div>
