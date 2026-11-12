<?php

namespace App\Http\Controllers;

use App\Enums\ArtworkStatus;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Models\Order;
use App\Models\Quote;
use App\Models\SavedDesign;
use App\Models\ShippingMethod;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Customer account (port of account.js hash routes): overview, orders, order detail, quotes,
 * quote detail, saved designs, artwork proofs, profile. Everything is scoped to the signed-in user —
 * other customers' records 404.
 */
class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $orders = $user->orders()->with(['items', 'artwork'])->latest()->get();
        $quotes = $user->quotes()->latest()->get();

        return view('account.index', [
            'user' => $user,
            'orders' => $orders,
            'openOrders' => $orders->reject(fn ($o) => in_array($o->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true))->count(),
            'quotes' => $quotes,
            'readyQuotes' => $quotes->where('status', QuoteStatus::Quoted),
            'proofs' => $user->artworkFiles()->with('order:id,number')->where('status', ArtworkStatus::ProofSent)->get(),
            'designCount' => $user->savedDesigns()->count(),
        ]);
    }

    public function orders(Request $request): View
    {
        return view('account.orders', [
            'orders' => $request->user()->orders()->with(['items', 'artwork'])->latest()->get(),
        ]);
    }

    public function order(Request $request, Order $order): View
    {
        $this->owns($request, $order->user_id);
        $order->load(['items.product', 'items.artwork.proofs', 'artwork', 'histories']);

        return view('account.order', [
            'order' => $order,
            'flow' => OrderStatus::flow(),
            'shipping' => ShippingMethod::query()->firstWhere('code', $order->shipping_method),
            'bank' => setting('store.bank', []),
        ]);
    }

    public function reorder(Request $request, Order $order, CartService $cart): RedirectResponse
    {
        $this->owns($request, $order->user_id);
        $r = $cart->reorder($order);

        if (! $r['added']) {
            return back()->with('toast', ['message' => 'None of these items can be reordered online — please request a quote.', 'type' => 'error']);
        }

        return back()->with('toast', [
            'message' => plural($r['added'], 'item').' added to your cart'.($r['skipped'] ? ' ('.count($r['skipped']).' unavailable)' : '').'.',
            'type' => 'success',
            'action' => ['label' => 'View cart', 'href' => route('cart')],
        ]);
    }

    public function quotes(Request $request): View
    {
        return view('account.quotes', [
            'quotes' => $request->user()->quotes()->with('items')->latest()->get(),
        ]);
    }

    public function quote(Request $request, Quote $quote): View
    {
        $this->owns($request, $quote->user_id);
        $quote->load(['items.product', 'lines', 'files', 'histories', 'order']);

        return view('account.quote', ['quote' => $quote]);
    }

    public function designs(Request $request): View
    {
        return view('account.designs', [
            'designs' => $request->user()->savedDesigns()->with('product')->latest('updated_at')->get(),
        ]);
    }

    public function deleteDesign(Request $request, SavedDesign $design): RedirectResponse
    {
        $this->owns($request, $design->user_id);
        $design->delete();

        return back()->with('toast', ['message' => 'Design deleted.']);
    }

    public function artwork(Request $request): View
    {
        return view('account.artwork', [
            'artwork' => $request->user()->artworkFiles()->with(['order:id,number', 'item:id,name'])->latest('updated_at')->get(),
        ]);
    }

    public function profile(): View
    {
        return view('account.profile');
    }

    private function owns(Request $request, ?int $userId): void
    {
        abort_unless($userId !== null && $request->user()->id === $userId, 404);
    }
}
