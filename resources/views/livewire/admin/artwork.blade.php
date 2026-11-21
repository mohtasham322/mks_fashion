@php
    use App\Enums\ArtworkStatus;
    use App\Support\LineFormatter as LF;
    use App\Support\PrivateFiles;
    $tabs = array_merge([['needs', 'Needs action', $needs], ['', 'All', $total]], array_map(fn ($s) => [$s->value, $s->label(), $counts[$s->value] ?? 0], ArtworkStatus::cases()));
    $label = fn ($a) => LF::artworkLabel($a->only(['kind', 'design_name', 'width', 'height', 'dim_unit', 'qty', 'area']));
@endphp
<div>
    <div class="a-head"><p>Customer files are stored privately and linked to each order item. Approving artwork never changes the order’s production or payment status.</p></div>
    <div class="cat-tabs" role="toolbar" aria-label="Filter artwork">
        @foreach ($tabs as [$key, $text, $n])
            <button type="button" class="cat-tab" wire:click="$set('status', '{{ $key }}')" aria-pressed="{{ $status === $key ? 'true' : 'false' }}" aria-current="{{ $status === $key ? 'true' : 'false' }}">{{ $text }} ({{ $n }})</button>
        @endforeach
    </div>

    <div aria-live="polite">
        @if ($list->isEmpty())
            <x-empty-state icon="check-circle" title="Nothing here" :text="$status === 'needs' ? 'No artwork needs staff action right now.' : 'No artwork in this status.'" />
        @else
            <div class="art-grid">
                @foreach ($list as $a)
                    @php $latest = $a->proofs->last(); $img = PrivateFiles::previewUrl($latest?->preview_path ?? $a->preview_path ?? $a->file_path); @endphp
                    <article class="art-card" wire:key="aw-{{ $a->id }}">
                        <div class="art-card__img">@if ($img)<img src="{{ $img }}" alt="Artwork preview for {{ $a->order?->number }}" loading="lazy">@else<span class="muted"><x-icon name="file" class="icon--lg" /><br>No preview</span>@endif</div>
                        <div class="art-card__body">
                            <div class="row row--between"><strong>{{ $a->order?->number }}</strong><x-status-badge :status="$a->status" /></div>
                            <span class="small">{{ $a->item?->name }} · {{ $label($a) }}</span>
                            @if ($a->item)@php [$tone, $ic, $tl] = LF::typeBadge($a->item); @endphp<span><span class="badge badge--{{ $tone }}"><x-icon :name="$ic" />{{ $tl }}</span></span>@endif
                            <span class="small muted">{{ $a->order?->contact['name'] ?? '—' }} · {{ $a->updated_at->diffForHumans() }}</span>
                            @if ($a->customer_notes)<span class="small">“{{ \Illuminate\Support\Str::limit($a->customer_notes, 80) }}”</span>@endif
                            <button type="button" class="btn btn--dark btn--sm mt-1" wire:click="open({{ $a->id }})">Review</button>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-2">{{ $list->links('partials.admin-pagination') }}</div>
        @endif
    </div>

    @if ($review)
        @php
            $latest = $review->proofs->last();
            $custPrev = PrivateFiles::previewUrl($review->preview_path ?? $review->file_path);
            $newPrev = $proof && method_exists($proof, 'isPreviewable') && $proof->isPreviewable() && ! $errors->has('proof') ? \App\Http\Controllers\UploadPreviewController::url($proof) : null;
            $proofPrev = $newPrev ?? PrivateFiles::previewUrl($latest?->preview_path);
        @endphp
        <x-admin.modal :title="'Review artwork — '.$review->order?->number" close="close" size="lg" wire:key="rv-{{ $review->id }}">
            <div class="compare">
                <figure>
                    <div class="proof-card__img">@if ($custPrev)<img src="{{ $custPrev }}" alt="Customer file">@else<x-icon name="file" class="icon--lg" />@endif</div>
                    <figcaption>Customer file:
                        @if ($review->file_path)<a href="{{ PrivateFiles::downloadUrl($review->file_path, $review->file_name) }}">{{ $review->file_name }}</a>@else not uploaded @endif
                        @if ($review->file_size) · {{ PrivateFiles::sizeText($review->file_size) }}@endif
                    </figcaption>
                </figure>
                <figure>
                    <div class="proof-card__img">@if ($proofPrev)<img src="{{ $proofPrev }}" alt="{{ $newPrev ? 'New proof' : 'Latest proof' }}">@else<span class="muted small">No proof sent yet</span>@endif</div>
                    <figcaption>{{ $newPrev ? 'New proof (not sent yet)' : ($latest ? 'Latest proof · '.$latest->created_at->format('j M Y, g:i a') : 'Proof') }}</figcaption>
                </figure>
            </div>
            <dl class="dl mt-3">
                <dt>Order</dt><dd>@if ($review->order)@can('orders')<a href="{{ route('admin.orders.show', $review->order) }}">{{ $review->order->number }}</a>@else{{ $review->order->number }}@endcan @endif</dd>
                <dt>Item</dt><dd>{{ $review->item?->name }}@if ($review->item) — {{ LF::summary($review->item) }}@endif</dd>
                <dt>Artwork</dt><dd>{{ $label($review) }}</dd>
                <dt>Customer</dt><dd>{{ $review->order?->contact['name'] ?? '—' }}</dd>
                <dt>Status</dt><dd><x-status-badge :status="$review->status" /></dd>
            </dl>
            @if ($review->item)
                <details class="mt-2"><summary class="small"><strong>Line print specification</strong></summary>
                    <table class="table spec-table table--compact"><tbody>@foreach (LF::specRows($review->item) as [$l, $v])<tr><th scope="row">{{ $l }}</th><td>{{ $v }}</td></tr>@endforeach</tbody></table>
                </details>
            @endif
            @if ($review->customer_notes)<div class="note mt-2"><div class="note__meta">Customer notes</div>{{ $review->customer_notes }}</div>@endif

            <div class="mt-3">
                <h3 class="h4">Send a proof</h3>
                <div class="dropzone @error('proof') is-invalid @enderror" style="padding:14px">
                    <label for="pf-file"><strong>Upload proof image</strong></label>
                    <p class="help mb-0">A mockup or flattened preview for the customer (PNG, JPG, WEBP or SVG). Leave empty to re-use the customer’s file.</p>
                    <input id="pf-file" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" wire:model="proof">
                    <div wire:loading wire:target="proof" class="small muted">Uploading…</div>
                </div>
                @error('proof')<p class="error-msg">{{ $message }}</p>@enderror
                <div class="field mt-2 @error('note') is-invalid @enderror">
                    <label class="label" for="pf-note">Note for customer <span class="opt">required for proof / revision</span></label>
                    <textarea class="textarea" id="pf-note" wire:model="note" style="min-height:70px" placeholder="E.g. front print 11 in wide, centred 3 in below collar."></textarea>
                    @error('note')<p class="error-msg">{{ $message }}</p>@enderror
                </div>
            </div>

            <h3 class="h4 mt-3">History</h3>
            <x-admin.history :histories="$review->histories" :enum="ArtworkStatus::class" />

            <x-slot:footer>
                <button type="button" class="btn btn--danger" wire:click="requestRevision" wire:loading.attr="disabled"><x-icon name="refresh" class="icon--sm" />Request revision</button>
                <button type="button" class="btn btn--outline" wire:click="sendProof" wire:loading.attr="disabled"><x-icon name="mail" class="icon--sm" />Send proof</button>
                <button type="button" class="btn btn--primary" wire:click="approve" wire:loading.attr="disabled"><x-icon name="check" class="icon--sm" />Approve for print</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
