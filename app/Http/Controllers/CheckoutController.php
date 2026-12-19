<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Services\Cart\CartService;
use App\Support\MetaPixel;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function cart(): View
    {
        return view('cart.index');
    }

    public function checkout(Request $request, CartService $cart, MetaPixel $meta): View
    {
        // Meta InitiateCheckout — once per cart contents, so refreshing the page doesn't count again.
        $ready = $cart->items()->reject(fn (CartItem $i) => $i->requires_quote)->values();
        if ($ready->isNotEmpty()) {
            $signature = md5($ready->map(fn (CartItem $i) => $i->id.':'.$i->qty.':'.$i->line_total)->implode(','));
            if ($request->session()->get('meta.checkout') !== $signature) {
                $request->session()->put('meta.checkout', $signature);
                $meta->track('InitiateCheckout', MetaPixel::linesData($ready, (float) $ready->sum('line_total')));
            }
        }

        return view('checkout.index');
    }

    /**
     * Order confirmation. Visible to the order's customer, or to the browser session that placed it
     * (guests) — never to anyone who just guesses an order number.
     */
    public function complete(Request $request, Order $order, MetaPixel $meta): View
    {
        $placedHere = in_array($order->number, (array) $request->session()->get('placed_orders', []), true);
        $owner = $request->user() && $request->user()->id === $order->user_id;
        abort_unless($placedHere || $owner, 404);

        $order->load('items.product', 'artwork');

        // Browser copy of the Meta Purchase event (the server copy was sent when the order was placed).
        $shown = (array) $request->session()->get('meta.purchases_shown', []);
        if ($placedHere && ! in_array($order->number, $shown, true)) {
            $request->session()->push('meta.purchases_shown', $order->number);
            $meta->browser('Purchase', MetaPixel::orderData($order), MetaPixel::purchaseEventId($order));
        }

        return view('checkout.complete', [
            'order' => $order,
            'needsArtwork' => $order->items->contains(fn ($i) => $i->requires_artwork_approval),
            'shipping' => ShippingMethod::query()->firstWhere('code', $order->shipping_method),
            'bank' => setting('store.bank', []),
        ]);
    }
}
