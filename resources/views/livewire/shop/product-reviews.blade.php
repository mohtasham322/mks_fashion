<section class="reviews" id="reviews" aria-labelledby="reviews-title">
    <div class="section-head reviews__head">
        <div><p class="eyebrow">What buyers say</p><h2 id="reviews-title">Customer reviews</h2></div>
        @unless ($writing)
            <button type="button" class="btn btn--outline" wire:click="openForm"><x-icon name="edit" />Write a review</button>
        @endunless
    </div>

    @if ($submitted)
        <div class="alert alert--success mb-3" role="status"><x-icon name="check" /><div><strong>Thank you for your review!</strong> It will appear here once our team has checked it.</div></div>
    @endif

    {{-- ---------- Write a review ---------- --}}
    @if ($writing)
        <div class="card review-form mb-3">
            <div class="card__title"><h3 class="h4 mb-0">Write a review</h3><button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="closeForm" aria-label="Close review form"><x-icon name="x" /></button></div>
            <form wire:submit="submit" novalidate>
                <fieldset class="field @error('rating') is-invalid @enderror">
                    <legend class="label">Your rating <span class="req">*</span></legend>
                    <div class="star-input" x-data="{ hover: 0, val: $wire.entangle('rating') }" @mouseleave="hover = 0" role="radiogroup" aria-label="Rating">
                        @for ($i = 1; $i <= 5; $i++)
                            <label class="star-input__star" :class="{ 'is-on': (hover || val) >= {{ $i }} }" @mouseenter="hover = {{ $i }}">
                                <input type="radio" name="review-rating" value="{{ $i }}" x-model.number="val" class="sr-only">
                                <x-icon name="star" /><span class="sr-only">{{ $i }} star{{ $i > 1 ? 's' : '' }}</span>
                            </label>
                        @endfor
                        <span class="star-input__text small muted" x-text="['Tap a star', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'][hover || val || 0]"></span>
                    </div>
                    @error('rating')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                </fieldset>
                <div class="field-row mt-2">
                    <div class="field @error('name') is-invalid @enderror">
                        <label class="label" for="rv-name">Your name <span class="req">*</span></label>
                        <input class="input" id="rv-name" wire:model="name" autocomplete="name" maxlength="100">
                        <p class="help">Shown with your review.</p>
                        @error('name')<p class="error-msg">{{ $message }}</p>@enderror
                    </div>
                    <div class="field @error('email') is-invalid @enderror">
                        <label class="label" for="rv-email">Email <span class="req">*</span></label>
                        <input class="input" id="rv-email" type="email" wire:model="email" autocomplete="email" inputmode="email" maxlength="190">
                        <p class="help">Never shown publicly.</p>
                        @error('email')<p class="error-msg">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="field @error('title') is-invalid @enderror">
                    <label class="label" for="rv-title">Review title <span class="opt">optional</span></label>
                    <input class="input" id="rv-title" wire:model="title" maxlength="120" placeholder="e.g. Great fit and soft fabric">
                    @error('title')<p class="error-msg">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('body') is-invalid @enderror">
                    <label class="label" for="rv-body">Your review <span class="req">*</span></label>
                    <textarea class="textarea" id="rv-body" wire:model="body" maxlength="2000" placeholder="How was the quality, fit and print?"></textarea>
                    @error('body')<p class="error-msg">{{ $message }}</p>@enderror
                </div>
                <div class="sr-only" aria-hidden="true"><label for="rv-website">Website</label><input id="rv-website" wire:model="website" tabindex="-1" autocomplete="off"></div>
                <div class="row mt-2" style="gap:10px">
                    <button type="submit" class="btn btn--primary" wire:loading.attr="disabled" wire:target="submit">Submit review</button>
                    <button type="button" class="btn btn--ghost" wire:click="closeForm">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    @if ($count === 0)
        @unless ($writing)
            <div class="reviews__empty">
                <x-rating-stars :value="0" size="lg" />
                <h3>No reviews yet</h3>
                <p class="muted">Bought this product? Share your experience to help other buyers.</p>
                <button type="button" class="btn btn--primary" wire:click="openForm">Be the first to review</button>
            </div>
        @endunless
    @else
        <div class="reviews__layout">
            {{-- ---------- Summary ---------- --}}
            <aside class="reviews__summary" aria-label="Rating summary">
                <div class="reviews__score">
                    <strong>{{ number_format($avg, 1) }}</strong>
                    <div>
                        <x-rating-stars :value="$avg" size="lg" />
                        <p class="small muted mb-0">Based on {{ $count }} {{ $count === 1 ? 'review' : 'reviews' }}</p>
                    </div>
                </div>
                <ul class="reviews__bars">
                    @foreach ($bars as $r => $b)
                        <li>
                            <span class="reviews__bar-label">{{ $r }} <x-icon name="star" class="icon--sm" /></span>
                            <span class="reviews__bar" role="img" aria-label="{{ $b['pct'] }}% of reviews gave {{ $r }} star{{ $r > 1 ? 's' : '' }}"><span style="width:{{ $b['pct'] }}%"></span></span>
                            <span class="reviews__bar-pct">{{ $b['pct'] }}%</span>
                        </li>
                    @endforeach
                </ul>
            </aside>

            {{-- ---------- List ---------- --}}
            <div class="reviews__main">
                <div class="reviews__toolbar">
                    <span class="small muted">Showing {{ $reviews->count() }} of {{ $count }}</span>
                    <label class="sr-only" for="rv-sort">Sort reviews</label>
                    <select class="select select--sm" id="rv-sort" wire:model.live="sort">
                        @foreach ($sorts as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                    </select>
                </div>
                <ul class="reviews__list">
                    @foreach ($reviews as $r)
                        <li class="review" wire:key="rv-{{ $r->id }}">
                            <div class="review__head">
                                <span class="avatar">{{ initials($r->name) }}</span>
                                <div class="review__who">
                                    <strong>{{ $r->name }}</strong>
                                    @if ($r->verified)<span class="review__verified"><x-icon name="check" class="icon--sm" />Verified buyer</span>@endif
                                </div>
                                <time class="review__date small muted" datetime="{{ $r->reviewed_on->toDateString() }}">{{ $r->reviewed_on->format('j M Y') }}</time>
                            </div>
                            <x-rating-stars :value="$r->rating" size="sm" />
                            @if ($r->title)<h3 class="review__title">{{ $r->title }}</h3>@endif
                            <p class="review__body">{{ $r->body }}</p>
                        </li>
                    @endforeach
                </ul>
                @if ($reviews->count() < $count)
                    <div class="reviews__more">
                        <button type="button" class="btn btn--outline" wire:click="more" wire:loading.attr="disabled" wire:target="more">Load more reviews</button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</section>
