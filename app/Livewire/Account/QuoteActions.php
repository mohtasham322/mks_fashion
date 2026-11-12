<?php

namespace App\Livewire\Account;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Accept / decline a sent quote, then add the accepted quote to the cart as one "quoted job" line. */
class QuoteActions extends Component
{
    #[Locked]
    public int $quoteId;

    public ?string $confirming = null; // 'accept' | 'decline'

    public function mount(Quote $quote): void
    {
        abort_unless($quote->user_id === Auth::id(), 404);
        $this->quoteId = $quote->id;
    }

    private function quote(): Quote
    {
        return Quote::query()->where('user_id', Auth::id())->findOrFail($this->quoteId);
    }

    public function respond(bool $accept)
    {
        $quote = $this->quote();
        if ($quote->status !== QuoteStatus::Quoted) {
            $this->dispatch('toast', message: 'This quote can no longer be changed.', type: 'error');

            return null;
        }
        if ($accept && $quote->validUntil()?->isPast()) {
            DB::transaction(function () use ($quote) {
                $quote->update(['status' => QuoteStatus::Expired]);
                $quote->recordStatus(QuoteStatus::Expired, 'Quote validity period ended.', 'System');
            });
            $this->dispatch('toast', message: 'This quote has expired — please request a new one.', type: 'error');

            return $this->redirectRoute('account.quote', $quote, navigate: false);
        }

        $status = $accept ? QuoteStatus::Accepted : QuoteStatus::Rejected;
        DB::transaction(function () use ($quote, $status, $accept) {
            $quote->update(['status' => $status]);
            $quote->recordStatus($status, $accept ? 'Accepted by customer in account.' : 'Declined by customer in account.', 'Customer');
        });
        session()->flash('toast', ['message' => $accept ? 'Quote accepted.' : 'Quote declined.', 'type' => 'success']);

        return $this->redirectRoute('account.quote', $quote, navigate: false);
    }

    public function addToCart(CartService $cart): void
    {
        try {
            $cart->addQuote($this->quote());
        } catch (CartException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }
        $this->dispatch('cart-updated', count: $cart->count());
        $this->dispatch('toast', message: 'Quoted job added to your cart.', type: 'success', action: ['label' => 'Checkout', 'href' => route('checkout')]);
    }

    public function render()
    {
        $quote = $this->quote();

        return view('livewire.account.quote-actions', [
            'quote' => $quote,
            'inCart' => app(CartService::class)->items()->contains('quote_id', $quote->id),
        ]);
    }
}
