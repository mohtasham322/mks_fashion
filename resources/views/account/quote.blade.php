@php use App\Support\LineFormatter as LF; use App\Support\Mockup; use App\Support\PrivateFiles; @endphp
<x-account-shell active="quotes" :title="'Quote '.$quote->number">
    <p class="mb-1"><a class="arrow-link small" href="{{ route('account.quotes') }}"><x-icon name="arrow-left" class="icon--sm" /> All quotes</a></p>
    <div class="row row--between">
        <h1 class="h2 mb-0" style="font-size:1.8rem">Quote {{ $quote->number }}</h1>
        <span class="row" style="gap:6px">
            @if ($quote->layout_review)<span class="badge badge--quote"><x-icon name="clipboard" />Layout review</span>@endif
            <x-status-badge :status="$quote->status" />
        </span>
    </div>
    <p class="muted">Requested {{ $quote->created_at->format('j M Y') }}{{ $quote->deadline ? ' · needed by '.$quote->deadline->format('j M Y') : '' }}</p>

    <div class="card">
        <h2 class="card__title">Requested items</h2>
        @foreach ($quote->items as $i)
            @php [$tone, $icon, $label] = LF::typeBadge($i); @endphp
            <div class="list-row">
                <span class="list-row__thumb">{!! Mockup::forLine($i->mockup) !!}</span>
                <div class="list-row__main">
                    <div class="list-row__title">{{ $i->name }}</div>
                    <div class="small muted"><span class="badge badge--{{ $tone }}"><x-icon :name="$icon" />{{ $label }}</span></div>
                    @if ($i->product_id)
                        <details class="mt-1"><summary class="small">Specifications</summary>
                            <table class="table spec-table table--compact"><tbody>@foreach (LF::specRows($i) as [$l, $v])<tr><th scope="row">{{ $l }}</th><td>{{ $v }}</td></tr>@endforeach</tbody></table>
                        </details>
                    @elseif (! empty($i->config['notes']))
                        <p class="small mb-0">{{ $i->config['notes'] }}</p>
                    @endif
                </div>
                <strong>{{ $i->unit === 'm' && ! (float) $i->qty ? 'Length TBC' : LF::qtyText($i) }}</strong>
            </div>
        @endforeach
        @if ($quote->files->isNotEmpty())
            <p class="small mt-2 mb-0"><x-icon name="image" class="icon--sm" /> Files:
                @foreach ($quote->files as $f)
                    @if ($f->file_path)<a href="{{ PrivateFiles::downloadUrl($f->file_path, $f->file_name) }}">{{ $f->file_name }}</a>@else{{ $f->file_name }}@endif{{ $loop->last ? '' : ', ' }}
                @endforeach
            </p>
        @endif
        @if ($quote->instructions)<p class="small mt-1 mb-0">Instructions: {{ $quote->instructions }}</p>@endif
    </div>

    @if (in_array($quote->status->value, ['quoted', 'accepted', 'converted'], true) && $quote->lines->isNotEmpty())
        <div class="card mt-3">
            <h2 class="card__title">Your quote</h2>
            @if ($quote->draft_message)<p>{{ $quote->draft_message }}</p>@endif
            <div class="table-wrap">
                <table class="table"><caption class="sr-only">Quote lines</caption>
                    <thead><tr><th scope="col">Description</th><th class="num" scope="col">Qty</th><th class="num" scope="col">Unit</th><th class="num" scope="col">Total</th></tr></thead>
                    <tbody>
                        @foreach ($quote->lines as $l)
                            <tr><td>{{ $l->label }}</td><td class="num">{{ fmt_qty($l->qty) }}{{ $l->unit_label ? ' '.$l->unit_label : '' }}</td><td class="num">{{ money($l->unit_price) }}</td><td class="num">{{ money($l->lineTotal()) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ((float) $quote->draft_discount)<div class="summary-line summary-line--discount"><span>Discount</span><span>− {{ money($quote->draft_discount) }}</span></div>@endif
            @if ((float) $quote->draft_shipping)<div class="summary-line"><span>Delivery</span><span>{{ money($quote->draft_shipping) }}</span></div>@endif
            <div class="summary-total"><span>Quote total</span><strong>{{ money($quote->draftTotal()) }}</strong></div>
            <p class="help">Valid for {{ $quote->valid_days ?: 14 }} days from sending{{ $quote->validUntil() ? ' (until '.$quote->validUntil()->format('j M Y').')' : '' }}.</p>

            <livewire:account.quote-actions :quote="$quote" />

            @if ($quote->order)
                <p class="mt-2"><a class="btn btn--dark btn--sm" href="{{ route('account.order', $quote->order) }}">View order {{ $quote->order->number }}</a></p>
            @endif
        </div>
    @else
        <div class="alert alert--info mt-3"><x-icon name="clock" />
            <span>{{ $quote->status->value === 'rejected' ? 'This quote was declined. '.($quote->histories->last()?->note ?? '') : 'We’re preparing your quote. You’ll see pricing here when it’s ready.' }}</span>
        </div>
    @endif
</x-account-shell>
