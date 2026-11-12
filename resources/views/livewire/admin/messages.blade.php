<div>
    <div class="toolbar">
        <div class="input-addon"><x-icon name="search" /><label class="sr-only" for="m-q">Search messages</label><input class="input" id="m-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Name, email, order #, text…"></div>
        <div class="cat-tabs" style="margin:0" role="toolbar" aria-label="Filter messages">
            @foreach ([['new', 'New', $counts['new'] ?? 0], ['handled', 'Handled', $counts['handled'] ?? 0], ['', 'All', $counts->sum()]] as [$k, $l, $n])
                <button type="button" class="cat-tab" wire:click="$set('status', '{{ $k }}')" aria-pressed="{{ $status === $k ? 'true' : 'false' }}" aria-current="{{ $status === $k ? 'true' : 'false' }}">{{ $l }} ({{ $n }})</button>
            @endforeach
        </div>
    </div>
    <div class="panel">
        @if ($messages->isEmpty())
            <div class="panel__body"><x-empty-state icon="message" title="No messages here" text="Messages sent from the contact page appear in this inbox." /></div>
        @else
            <div class="panel__body">
                @foreach ($messages as $m)
                    <div class="summary-line" style="align-items:flex-start;flex-wrap:wrap" wire:key="m-{{ $m->id }}">
                        <div style="flex:1;min-width:220px">
                            <button type="button" class="link-btn strong" wire:click="toggle({{ $m->id }})" aria-expanded="{{ $openId === $m->id ? 'true' : 'false' }}">{{ $m->name }}</button>
                            @if ($m->status === 'new')<span class="badge badge--info">New</span>@endif
                            <br><span class="small muted">{{ $m->topic ? $m->topic.' · ' : '' }}{{ $m->created_at->diffForHumans() }}@if ($m->order_reference) · re {{ $m->order_reference }}@endif</span>
                            @if ($openId === $m->id)
                                <p class="mt-1 mb-1" style="white-space:pre-line">{{ $m->message }}</p>
                                <dl class="dl small"><dt>Email</dt><dd><a href="mailto:{{ $m->email }}">{{ $m->email }}</a></dd>@if ($m->phone)<dt>Phone</dt><dd><a href="tel:{{ $m->phone }}">{{ $m->phone }}</a></dd>@endif</dl>
                            @else
                                <p class="small mb-0">{{ \Illuminate\Support\Str::limit($m->message, 140) }}</p>
                            @endif
                        </div>
                        <div class="row" style="gap:6px">
                            <a class="btn btn--outline btn--sm" href="mailto:{{ $m->email }}?subject={{ rawurlencode('Re: your message to MKS Fashion'.($m->order_reference ? ' ('.$m->order_reference.')' : '')) }}"><x-icon name="mail" class="icon--sm" />Reply</a>
                            @if ($m->status === 'new')
                                <button type="button" class="btn btn--dark btn--sm" wire:click="setStatus({{ $m->id }}, 'handled')"><x-icon name="check" class="icon--sm" />Mark handled</button>
                            @else
                                <button type="button" class="btn btn--ghost btn--sm" wire:click="setStatus({{ $m->id }}, 'new')">Reopen</button>
                            @endif
                        </div>
                    </div>
                @endforeach
                {{ $messages->links('partials.admin-pagination') }}
            </div>
        @endif
    </div>
</div>
