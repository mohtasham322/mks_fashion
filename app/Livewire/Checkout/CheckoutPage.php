<?php

namespace App\Livewire\Checkout;

use App\Enums\PaymentMethod;
use App\Models\CartItem;
use App\Models\ShippingMethod;
use App\Rules\Phone;
use App\Rules\Postcode;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Checkout\CheckoutService;
use App\Support\MetaPixel;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Session;
use Livewire\Component;

/**
 * Checkout (port of pages/checkout.js): Contact → Shipping → Delivery → Review & payment.
 * The draft is kept in the session so a refresh doesn't lose it.
 * Payment: cash on delivery or bank transfer (settings.store.payments).
 */
class CheckoutPage extends Component
{
    public const STEPS = ['Contact', 'Shipping', 'Delivery', 'Review'];

    #[Session]
    public int $step = 0;

    #[Session]
    public string $name = '';

    #[Session]
    public string $email = '';

    #[Session]
    public string $phone = '';

    #[Session]
    public string $address = '';

    #[Session]
    public string $city = '';

    #[Session]
    public string $postcode = '';

    #[Session]
    public string $country = 'Pakistan';

    #[Session]
    public string $notes = '';

    #[Session]
    public string $shippingMethod = 'standard';

    #[Session]
    public string $paymentMethod = '';

    public bool $agree = false;

    public function mount(): void
    {
        if ($u = Auth::user()) {
            $this->name = $this->name ?: $u->name;
            $this->email = $this->email ?: $u->email;
            $this->phone = $this->phone ?: (string) $u->phone;
            $this->address = $this->address ?: (string) $u->address;
            $this->city = $this->city ?: (string) $u->city;
            $this->postcode = $this->postcode ?: (string) $u->postcode;
        }
        $methods = $this->paymentMethods();
        if (! array_key_exists($this->paymentMethod, $methods)) {
            $this->paymentMethod = (string) array_key_first($methods);
        }
        if (! ShippingMethod::query()->active()->where('code', $this->shippingMethod)->exists()) {
            $this->shippingMethod = (string) ShippingMethod::query()->active()->value('code');
        }
        $this->step = max(0, min(3, $this->step));
    }

    /** @return array<string, PaymentMethod> enabled methods only */
    private function paymentMethods(): array
    {
        $out = [];
        foreach (PaymentMethod::cases() as $m) {
            if (setting('store.payments.'.$m->value, false)) {
                $out[$m->value] = $m;
            }
        }

        return $out;
    }

    private function rulesFor(int $step): array
    {
        return match ($step) {
            0 => [
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'email' => ['required', 'email', 'max:190'],
                'phone' => ['required', new Phone],
            ],
            1 => [
                'address' => ['required', 'string', 'min:5', 'max:255'],
                'city' => ['required', 'string', 'max:100'],
                'postcode' => ['nullable', new Postcode],
                'country' => ['required', 'in:Pakistan,Other — the team will confirm'],
                'notes' => ['nullable', 'string', 'max:500'],
            ],
            2 => [
                'shippingMethod' => ['required', 'exists:shipping_methods,code'],
            ],
            default => [
                'paymentMethod' => ['required', 'in:'.implode(',', array_keys($this->paymentMethods()))],
                'agree' => ['accepted'],
            ],
        };
    }

    protected function messages(): array
    {
        return [
            'paymentMethod.required' => 'Choose a payment method.',
            'paymentMethod.in' => 'Choose a payment method.',
            'agree.accepted' => 'Please confirm you have reviewed your order.',
            'shippingMethod.required' => 'Choose a delivery method.',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['name' => 'full name', 'phone' => 'phone number', 'address' => 'street address', 'postcode' => 'postal code', 'shippingMethod' => 'delivery method'];
    }

    public function next(): void
    {
        $this->validate($this->rulesFor($this->step));
        $this->step = min(3, $this->step + 1);
        $this->dispatch('checkout-step');
    }

    public function back(): void
    {
        $this->step = max(0, $this->step - 1);
        $this->resetErrorBag();
        $this->dispatch('checkout-step');
    }

    public function goTo(int $step): void
    {
        if ($step < $this->step) {
            $this->step = $step;
            $this->resetErrorBag();
            $this->dispatch('checkout-step');
        }
    }

    public function placeOrder(CheckoutService $checkout)
    {
        // Re-validate every step — the draft may be old or edited in another tab.
        foreach ([0, 1, 2, 3] as $s) {
            try {
                $this->validate($this->rulesFor($s));
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->step = $s;
                throw $e;
            }
        }

        try {
            $order = $checkout->place([
                'contact' => ['name' => trim($this->name), 'email' => trim($this->email), 'phone' => trim($this->phone)],
                'shipping' => ['address' => trim($this->address), 'city' => trim($this->city), 'postcode' => trim($this->postcode) ?: null, 'country' => $this->country],
                'shippingMethod' => $this->shippingMethod,
                'paymentMethod' => $this->paymentMethod,
                'notes' => $this->notes,
            ], Auth::user());
        } catch (CartException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return null;
        }

        // Meta Purchase (server copy; the confirmation page fires the browser copy with the same id).
        $meta = app(MetaPixel::class);
        $customer = MetaPixel::customerFromOrder($order);
        $meta->track('Purchase', MetaPixel::orderData($order->load('items')), $customer, MetaPixel::purchaseEventId($order), browser: false);
        $meta->rememberCustomer($customer);

        // Guests may view this order's confirmation page from this session.
        session()->push('placed_orders', $order->number);
        $this->reset('step', 'notes', 'agree');

        return $this->redirectRoute('checkout.complete', $order, navigate: false);
    }

    public function render()
    {
        $cart = app(CartService::class);
        $items = $cart->items();
        $ready = $items->reject(fn (CartItem $i) => $i->requires_quote)->values();
        $totals = $cart->totals($this->step >= 2 ? $this->shippingMethod : null);

        return view('livewire.checkout.checkout-page', [
            'ready' => $ready,
            'quoteCount' => $items->count() - $ready->count(),
            'totals' => $totals,
            'shippingMethods' => ShippingMethod::query()->active()->get(),
            'paymentMethods' => $this->paymentMethods(),
            'selectedShipping' => ShippingMethod::query()->firstWhere('code', $this->shippingMethod),
            'bank' => setting('store.bank', []),
            'steps' => self::STEPS,
            'signedIn' => Auth::check(),
        ]);
    }
}
