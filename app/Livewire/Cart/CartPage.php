<?php

namespace App\Livewire\Cart;

use App\Models\CartItem;
use App\Rules\Phone;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Pricing\PricingService;
use App\Services\Quotes\QuoteService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Cart page (port of pages/cart.js): editable lines, remove with undo, coupon,
 * "ready for checkout" vs "needs a quote / layout review" groups, quote request.
 */
class CartPage extends Component
{
    public string $coupon = '';

    /** Last removed line (for the toast's Undo). */
    public ?array $undo = null;

    /** @var array<int, string> cart item id => error message */
    public array $itemErrors = [];

    /* ---- "Edit sizes & qty" modal ---- */
    public ?int $editingId = null;

    public ?string $editColor = null;

    /** @var array<string, int|string> */
    public array $editSizes = [];

    /* ---- quote request modal ---- */
    public bool $showQuote = false;

    public string $qName = '';

    public string $qCompany = '';

    public string $qEmail = '';

    public string $qPhone = '';

    public string $qCity = '';

    public string $qDeadline = '';

    public string $qNotes = '';

    public bool $qConsent = false;

    public ?string $sentQuote = null;

    private function cart(): CartService
    {
        return app(CartService::class);
    }

    /** Run a cart change; show errors on the line; refresh the header count. */
    private function attempt(int $id, callable $fn): void
    {
        unset($this->itemErrors[$id]);
        try {
            $fn($this->cart()->find($id));
        } catch (CartException $e) {
            $this->itemErrors[$id] = $e->getMessage();

            return;
        }
        $this->dispatch('cart-updated', count: $this->cart()->count());
    }

    /* ---------------- line edits ---------------- */

    public function setQty(int $id, $qty): void
    {
        $this->attempt($id, fn (CartItem $i) => $this->cart()->setQty($i, (int) $qty));
    }

    public function step(int $id, int $delta): void
    {
        $this->attempt($id, fn (CartItem $i) => $this->cart()->setQty($i, (int) $i->qty + $delta));
    }

    public function setColor(int $id, string $color): void
    {
        $this->attempt($id, fn (CartItem $i) => $this->cart()->update($i, ['color' => $color]));
    }

    public function setSize(int $id, string $size): void
    {
        $this->attempt($id, fn (CartItem $i) => $this->cart()->update($i, ['sizes' => [$size => (int) $i->qty]]));
    }

    public function setOption(int $id, string $optionId, string $value): void
    {
        $this->attempt($id, function (CartItem $i) use ($optionId, $value) {
            $options = $i->config['options'] ?? [];
            $options[$optionId] = $value;
            $this->cart()->update($i, ['options' => $options]);
        });
    }

    public function remove(int $id): void
    {
        try {
            $item = $this->cart()->find($id);
        } catch (CartException) {
            return;
        }
        $name = $item->order_type?->value === 'quote' ? 'Quoted job' : ($item->product?->name ?? 'Item');
        $this->undo = $this->cart()->remove($item);
        unset($this->itemErrors[$id]);

        $this->dispatch('cart-updated', count: $this->cart()->count());
        $this->dispatch('toast', message: '“'.$name.'” removed.', action: ['label' => 'Undo', 'event' => 'cart-undo']);
    }

    #[On('cart-undo')]
    public function undoRemove(): void
    {
        if (! $this->undo) {
            return;
        }
        $this->cart()->restore($this->undo);
        $this->undo = null;
        $this->dispatch('cart-updated', count: $this->cart()->count());
    }

    /* ---------------- coupon ---------------- */

    public function applyCoupon(): void
    {
        $this->resetErrorBag('coupon');
        try {
            $this->cart()->applyCoupon($this->coupon);
        } catch (CartException $e) {
            $this->addError('coupon', $e->getMessage());

            return;
        }
        $this->coupon = '';
        $this->dispatch('toast', message: 'Coupon applied.', type: 'success');
    }

    public function removeCoupon(): void
    {
        $this->cart()->removeCoupon();
    }

    /* ---------------- sizes modal (custom garments) ---------------- */

    public function openSizes(int $id): void
    {
        $item = $this->cart()->find($id);
        $this->editingId = $item->id;
        $this->editColor = $item->config['color'] ?? null;
        $this->editSizes = array_map('intval', $item->config['sizes'] ?? []);
        $this->resetErrorBag('editSizes');
    }

    public function closeSizes(): void
    {
        $this->editingId = null;
        $this->editSizes = [];
    }

    public function saveSizes(): void
    {
        $sizes = array_filter(array_map('intval', $this->editSizes), fn ($q) => $q > 0);
        if (! $sizes) {
            $this->addError('editSizes', 'Enter at least one size quantity.');

            return;
        }
        $id = $this->editingId;
        try {
            // Replace the whole size map (not merge) so sizes set to 0 are removed.
            $item = $this->cart()->find($id);
            $config = $item->config;
            $config['sizes'] = $sizes;
            $config['color'] = $this->editColor;
            $item->config = $config;
            $this->cart()->update($item);
        } catch (CartException $e) {
            $this->addError('editSizes', $e->getMessage());

            return;
        }
        $this->closeSizes();
        $this->dispatch('cart-updated', count: $this->cart()->count());
        $this->dispatch('toast', message: 'Item updated.', type: 'success');
    }

    /* ---------------- quote request for quote-only lines ---------------- */

    public function openQuote(): void
    {
        $u = Auth::user();
        $this->qName = $this->qName ?: (string) $u?->name;
        $this->qEmail = $this->qEmail ?: (string) $u?->email;
        $this->qPhone = $this->qPhone ?: (string) $u?->phone;
        $this->qCompany = $this->qCompany ?: (string) $u?->company;
        $this->qCity = $this->qCity ?: (string) $u?->city;
        $this->showQuote = true;
        $this->sentQuote = null;
    }

    public function submitQuote(QuoteService $quotes): void
    {
        $this->validate([
            'qName' => ['required', 'string', 'min:2', 'max:120'],
            'qEmail' => ['required', 'email', 'max:190'],
            'qPhone' => ['required', new Phone],
            'qCity' => ['required', 'string', 'max:100'],
            'qCompany' => ['nullable', 'string', 'max:150'],
            'qDeadline' => ['nullable', 'date', 'after:today'],
            'qNotes' => ['nullable', 'string', 'max:2000'],
            'qConsent' => ['accepted'],
        ], [
            'qConsent.accepted' => 'Please confirm we may contact you.',
            'qDeadline.after' => 'Deadline must be at least 1 day from today.',
        ], [
            'qName' => 'full name', 'qEmail' => 'email', 'qPhone' => 'phone', 'qCity' => 'city', 'qDeadline' => 'deadline',
        ]);

        $lines = $this->cart()->items()->filter(fn (CartItem $i) => $i->requires_quote)->values();
        if ($lines->isEmpty()) {
            $this->showQuote = false;

            return;
        }

        $quote = $quotes->fromCartLines($lines, [
            'name' => $this->qName, 'email' => $this->qEmail, 'phone' => $this->qPhone,
            'company' => $this->qCompany, 'city' => $this->qCity, 'preferred' => 'whatsapp',
        ], $this->qDeadline ?: null, $this->qNotes, Auth::user());

        $this->sentQuote = $quote->number;
        $this->reset('qDeadline', 'qNotes', 'qConsent');
        $this->dispatch('cart-updated', count: $this->cart()->count());
    }

    public function closeQuote(): void
    {
        $this->showQuote = false;
        $this->sentQuote = null;
    }

    /* ---------------- render ---------------- */

    public function render()
    {
        $cart = $this->cart();
        $items = $cart->items();
        $totals = $cart->totals();

        $editing = $this->editingId ? $items->firstWhere('id', $this->editingId) : null;
        $editEstimate = null;
        if ($editing && $editing->product) {
            $cfg = $editing->config;
            $cfg['sizes'] = array_filter(array_map('intval', $this->editSizes), fn ($q) => $q > 0);
            $cfg['color'] = $this->editColor;
            $editEstimate = app(PricingService::class)->estimate($editing->product, $cfg);
        }

        return view('livewire.cart.cart-page', [
            'ready' => $items->reject(fn (CartItem $i) => $i->requires_quote)->values(),
            'quoteLines' => $items->filter(fn (CartItem $i) => $i->requires_quote)->values(),
            'totals' => $totals,
            'editing' => $editing,
            'editEstimate' => $editEstimate,
        ]);
    }
}
