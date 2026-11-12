<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ShippingMethod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function cart(): View
    {
        return view('cart.index');
    }

    public function checkout(): View
    {
        return view('checkout.index');
    }

    /**
     * Order confirmation. Visible to the order's customer, or to the browser session that placed it
     * (guests) — never to anyone who just guesses an order number.
     */
    public function complete(Request $request, Order $order): View
    {
        $placedHere = in_array($order->number, (array) $request->session()->get('placed_orders', []), true);
        $owner = $request->user() && $request->user()->id === $order->user_id;
        abort_unless($placedHere || $owner, 404);

        $order->load('items.product', 'artwork');

        return view('checkout.complete', [
            'order' => $order,
            'needsArtwork' => $order->items->contains(fn ($i) => $i->requires_artwork_approval),
            'shipping' => ShippingMethod::query()->firstWhere('code', $order->shipping_method),
            'bank' => setting('store.bank', []),
        ]);
    }
}
