<div>
    @if ($quote->status->value === 'quoted')
        @if ($confirming)
            <div class="alert {{ $confirming === 'accept' ? 'alert--info' : 'alert--warn' }} mt-2"><x-icon name="info" /><div>
                <strong>{{ $confirming === 'accept' ? 'Accept this quote?' : 'Decline this quote?' }}</strong>
                {{ $confirming === 'accept' ? 'You can then add it to your cart and check out with cash on delivery or bank transfer. Artwork proofs follow before printing.' : 'You can always request a new quote later.' }}
                <div class="row mt-1" style="gap:8px">
                    <button type="button" class="btn btn--sm {{ $confirming === 'accept' ? 'btn--primary' : 'btn--danger' }}" wire:click="respond({{ $confirming === 'accept' ? 'true' : 'false' }})" wire:loading.attr="disabled">{{ $confirming === 'accept' ? 'Accept quote' : 'Decline quote' }}</button>
                    <button type="button" class="btn btn--ghost btn--sm" wire:click="$set('confirming', null)">Cancel</button>
                </div>
            </div></div>
        @else
            <div class="row mt-2">
                <button type="button" class="btn btn--primary" wire:click="$set('confirming', 'accept')">Accept quote</button>
                <button type="button" class="btn btn--ghost" wire:click="$set('confirming', 'decline')">Decline</button>
            </div>
        @endif
    @elseif ($quote->status->value === 'accepted')
        <div class="alert alert--success mt-2"><x-icon name="check-circle" /><span>You accepted this quote. Add it to your cart to check out, or wait for the team to convert it into an order.</span></div>
        <p class="mt-2">
            @if ($inCart)
                <a class="btn btn--primary" href="{{ route('checkout') }}"><x-icon name="cart" />In your cart — go to checkout</a>
            @else
                <button type="button" class="btn btn--primary" wire:click="addToCart" wire:loading.attr="disabled"><x-icon name="cart" />Add quoted job to cart</button>
            @endif
        </p>
    @endif
</div>
