@php use App\Livewire\Admin\Content; @endphp
<div>
    <div class="a-head"><p>Changes appear on the storefront homepage as soon as you publish.</p></div>

    @if ($errors->any())
        <div class="alert alert--danger mb-2" role="alert" tabindex="-1" x-data x-init="$el.focus()"><x-icon name="alert" /><div><strong>Can’t publish yet:</strong> {{ $errors->first() }}</div></div>
    @endif

    <form id="content-form" wire:submit="save" novalidate x-data x-on:submit="window.onbeforeunload = null">
        <div class="detail">
            <div>
                <section class="panel">
                    <div class="panel__head"><h2>Announcement bar</h2><label class="check"><input type="checkbox" wire:model.live="announcement.enabled"><span>Show</span></label></div>
                    <div class="panel__body">
                        <div class="field @error('announcement.text') is-invalid @enderror"><label class="label" for="an-text">Message</label><input class="input" id="an-text" maxlength="140" wire:model.blur="announcement.text">@error('announcement.text')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field-row">
                            <div class="field"><label class="label" for="an-lt">Link text</label><input class="input" id="an-lt" wire:model.blur="announcement.linkText"></div>
                            <div class="field @error('announcement.link') is-invalid @enderror"><label class="label" for="an-l">Link URL</label><input class="input" id="an-l" wire:model.blur="announcement.link"><p class="help">A page on this site (e.g. /customize) or a full https:// link.</p>@error('announcement.link')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2>Hero</h2></div>
                    <div class="panel__body">
                        <div class="field"><label class="label" for="h-eb">Eyebrow</label><input class="input" id="h-eb" wire:model.live.debounce.400ms="hero.eyebrow"></div>
                        <div class="field-row field-row--3">
                            <div class="field @error('hero.line1') is-invalid @enderror"><label class="label" for="h-1">Headline line 1</label><input class="input" id="h-1" wire:model.live.debounce.400ms="hero.line1"></div>
                            <div class="field"><label class="label" for="h-2">Line 2</label><input class="input" id="h-2" wire:model.live.debounce.400ms="hero.line2"></div>
                            <div class="field @error('hero.accent') is-invalid @enderror"><label class="label" for="h-3">Accent line (orange)</label><input class="input" id="h-3" wire:model.live.debounce.400ms="hero.accent"></div>
                        </div>
                        <div class="field"><label class="label" for="h-lead">Intro text</label><textarea class="textarea" id="h-lead" maxlength="220" style="min-height:80px" wire:model.live.debounce.400ms="hero.lead"></textarea></div>
                        <div class="field-row">
                            <div class="field"><label class="label" for="h-pl">Primary button</label><input class="input" id="h-pl" wire:model.blur="hero.primaryLabel"></div>
                            <div class="field @error('hero.primaryLink') is-invalid @enderror"><label class="label" for="h-pk">Primary link</label><input class="input" id="h-pk" wire:model.blur="hero.primaryLink">@error('hero.primaryLink')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        </div>
                        <div class="field-row">
                            <div class="field"><label class="label" for="h-sl">Secondary button</label><input class="input" id="h-sl" wire:model.blur="hero.secondaryLabel"></div>
                            <div class="field @error('hero.secondaryLink') is-invalid @enderror"><label class="label" for="h-sk">Secondary link</label><input class="input" id="h-sk" wire:model.blur="hero.secondaryLink">@error('hero.secondaryLink')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        </div>
                        <fieldset class="mt-2"><legend class="label mb-1">Hero image</legend>
                            <div class="options">
                                @foreach (Content::HERO_PHOTOS as $ph)
                                    <label class="option"><input type="radio" name="hero-img" value="{{ $ph }}" wire:model.live="hero.image"><span class="option__box" style="flex-direction:column"><img src="{{ photo_url($ph) }}" alt="" style="border-radius:8px;aspect-ratio:16/9;object-fit:cover;width:100%" loading="lazy"><span class="small">{{ $ph }}</span></span></label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2>Featured products</h2><span class="small muted">{{ count($featured) }} of {{ Content::MAX_FEATURED }}</span></div>
                    <div class="panel__body">
                        <ol class="stack-sm" style="padding-left:20px">
                            @foreach ($featuredRows as $i => $row)
                                <li wire:key="fp-{{ $row['slug'] }}"><div class="row row--between">
                                    <span>{{ $row['product']?->name ?? $row['slug'] }}@if (! $row['product']) <span class="badge badge--danger">Not found</span>@elseif ($row['product']->status->value !== 'active') <span class="badge badge--muted">Not visible</span>@endif</span>
                                    <span class="row" style="gap:2px">
                                        <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="moveFeatured({{ $i }}, -1)" aria-label="Move up" @disabled($i === 0)><x-icon name="arrow-up" /></button>
                                        <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="moveFeatured({{ $i }}, 1)" aria-label="Move down" @disabled($i === count($featuredRows) - 1)><x-icon name="arrow-down" /></button>
                                        <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="removeFeatured({{ $i }})" aria-label="Remove"><x-icon name="x" /></button>
                                    </span>
                                </div></li>
                            @endforeach
                        </ol>
                        <p class="help mt-1">Products listed here show first on the homepage, in this order. Products with “Featured” ticked in the product editor fill the remaining places (up to 8 in total). Only active products are shown.</p>
                        @if (count($featured) < Content::MAX_FEATURED)
                            <div class="input-group mt-2"><label class="sr-only" for="f-add">Add featured product</label><select class="select select--sm" id="f-add" wire:model.live="addFeatured"><option value="">Add a product…</option>@foreach ($available as $p)<option value="{{ $p->slug }}">{{ $p->name }}</option>@endforeach</select></div>
                        @endif
                    </div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2>Testimonials</h2></div>
                    <div class="panel__body">
                        @foreach ($testimonials as $i => $t)
                            <div class="card card--flat mt-2" wire:key="t-{{ $t['id'] ?? 'new-'.$i }}">
                                <div class="row row--between"><strong>Testimonial {{ $i + 1 }}</strong><span class="row" style="gap:8px"><label class="check"><input type="checkbox" wire:model="testimonials.{{ $i }}.active"><span>Show</span></label><button type="button" class="btn btn--ghost btn--sm" wire:click="removeTestimonial({{ $i }})"><x-icon name="trash" class="icon--sm" />Remove</button></span></div>
                                <div class="field-row field-row--3">
                                    <div class="field @error('testimonials.'.$i.'.name') is-invalid @enderror"><label class="label" for="t-n-{{ $i }}">Name</label><input class="input" id="t-n-{{ $i }}" wire:model.blur="testimonials.{{ $i }}.name"></div>
                                    <div class="field"><label class="label" for="t-r-{{ $i }}">Role</label><input class="input" id="t-r-{{ $i }}" wire:model.blur="testimonials.{{ $i }}.role"></div>
                                    <div class="field"><label class="label" for="t-s-{{ $i }}">Rating</label><select class="select" id="t-s-{{ $i }}" wire:model="testimonials.{{ $i }}.rating">@for ($s = 5; $s >= 1; $s--)<option value="{{ $s }}">{{ $s }} ★</option>@endfor</select></div>
                                </div>
                                <div class="field @error('testimonials.'.$i.'.body') is-invalid @enderror"><label class="label" for="t-t-{{ $i }}">Quote</label><textarea class="textarea" id="t-t-{{ $i }}" maxlength="300" style="min-height:80px" wire:model.blur="testimonials.{{ $i }}.body"></textarea></div>
                            </div>
                        @endforeach
                        <button type="button" class="btn btn--outline btn--sm mt-2" wire:click="addTestimonial"><x-icon name="plus" class="icon--sm" />Add testimonial</button>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2>FAQs</h2><span class="small muted">Shown on the FAQ page; tick “homepage” to feature them</span></div>
                    <div class="panel__body">
                        @foreach ($faqs as $i => $f)
                            <div class="card card--flat mt-2" wire:key="q-{{ $f['id'] ?? 'new-'.$i }}">
                                <div class="row row--between">
                                    <span class="row" style="gap:12px"><label class="check"><input type="checkbox" wire:model="faqs.{{ $i }}.show_on_home"><span>Show on homepage</span></label><label class="check"><input type="checkbox" wire:model="faqs.{{ $i }}.active"><span>Published</span></label></span>
                                    <span class="row" style="gap:2px">
                                        <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="moveFaq({{ $i }}, -1)" aria-label="Move FAQ up" @disabled($i === 0)><x-icon name="arrow-up" /></button>
                                        <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="moveFaq({{ $i }}, 1)" aria-label="Move FAQ down" @disabled($i === count($faqs) - 1)><x-icon name="arrow-down" /></button>
                                        <button type="button" class="btn btn--ghost btn--sm" wire:click="removeFaq({{ $i }})"><x-icon name="trash" class="icon--sm" />Remove</button>
                                    </span>
                                </div>
                                <div class="field-row">
                                    <div class="field @error('faqs.'.$i.'.question') is-invalid @enderror"><label class="label" for="q-q-{{ $i }}">Question</label><input class="input" id="q-q-{{ $i }}" wire:model.blur="faqs.{{ $i }}.question"></div>
                                    <div class="field @error('faqs.'.$i.'.category') is-invalid @enderror"><label class="label" for="q-c-{{ $i }}">Topic</label><input class="input" id="q-c-{{ $i }}" wire:model.blur="faqs.{{ $i }}.category"></div>
                                </div>
                                <div class="field @error('faqs.'.$i.'.answer') is-invalid @enderror"><label class="label" for="q-a-{{ $i }}">Answer</label><textarea class="textarea" id="q-a-{{ $i }}" wire:model.blur="faqs.{{ $i }}.answer"></textarea></div>
                            </div>
                        @endforeach
                        <button type="button" class="btn btn--outline btn--sm mt-2" wire:click="addFaq"><x-icon name="plus" class="icon--sm" />Add FAQ</button>
                    </div>
                </section>
            </div>

            <aside>
                <section class="panel" style="position:sticky;top:80px">
                    <div class="panel__head"><h2>Hero preview</h2></div>
                    <div class="panel__body" style="background:var(--teal-900);border-radius:0 0 var(--radius) var(--radius)">
                        <p class="eyebrow" style="color:var(--orange)">{{ $hero['eyebrow'] }}</p>
                        <p style="font-family:var(--font-head);font-weight:800;font-size:1.6rem;line-height:1.05;text-transform:uppercase;color:#fff;margin:0 0 8px">{{ $hero['line1'] }} {{ $hero['line2'] }}<br><span style="color:var(--orange)">{{ $hero['accent'] }}</span></p>
                        <p class="small" style="color:var(--cream-200)">{{ $hero['lead'] }}</p>
                        <img src="{{ photo_url($hero['image']) }}" alt="" style="border-radius:10px">
                        <p class="small mt-1 mb-0" style="color:var(--cream)" role="status">{{ $dirty ? 'Unpublished changes' : 'Published' }}</p>
                    </div>
                </section>
                <div class="panel mt-2"><div class="panel__body"><button type="submit" class="btn btn--primary btn--block" wire:loading.attr="disabled" wire:target="save"><x-icon name="save" />Publish changes</button></div></div>
            </aside>
        </div>
    </form>
    <div x-data x-effect="void (window.onbeforeunload = $wire.dirty ? (e => { e.preventDefault(); e.returnValue = ''; }) : null)"></div>
</div>
