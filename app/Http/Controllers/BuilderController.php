<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Pricing\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * /customize — ordering-path chooser + the two builders (port of customize.js boot section).
 * URL params: ?path=garment|transfers|meter  ?product=slug  ?color=code  ?design=id  ?cartItem=id
 */
class BuilderController extends Controller
{
    public const PATHS = [
        'garment' => ['Printed garments', 'shirt'],
        'transfers' => ['Prints only — by quantity', 'layers'],
        'meter' => ['Printing by the metre', 'ruler'],
    ];

    public function __invoke(Request $request, CartService $cart, PricingService $pricing): View|RedirectResponse
    {
        $paths = $this->enabledPaths($pricing);
        $path = $request->query('path');
        $product = $request->query('product') ? Product::active()->where('slug', $request->query('product'))->first() : null;

        // Editing a cart line opens the builder that line came from
        $cartItemId = $request->integer('cartItem') ?: null;
        if ($cartItemId) {
            try {
                $item = $cart->find($cartItemId);
                $path = match ($item->order_type->value) { 'meter' => 'meter', 'transfer' => 'transfers', default => 'garment' };
                $product = $item->product;
            } catch (CartException) {
                $cartItemId = null;
                session()->flash('toast', ['message' => 'That cart item could not be found.', 'type' => 'error']);
            }
        }

        if (! $path && $product) {
            $path = match ($product->customizationMode()) { 'meter' => 'meter', 'transfers' => 'transfers', default => 'garment' };
        }
        if (! $path && $request->query('design')) {
            $path = 'garment';
        }
        if ($path && ! isset($paths[$path])) {
            return redirect()->route('customize')->with('toast', ['message' => 'That ordering option is not available right now.', 'type' => 'error']);
        }

        if (in_array($path, ['transfers', 'meter'], true)) {
            $printProduct = Product::active()->get()->first(fn (Product $p) => $p->customizationMode() === $path);
            abort_unless($printProduct, 404, 'This print service is not configured.');

            return view('customize.index', [
                'path' => $path, 'paths' => $paths, 'printProduct' => $printProduct, 'cartItemId' => $cartItemId,
            ]);
        }

        if ($path === 'garment') {
            if ($product && ! $product->isCustomizable()) {
                session()->flash('toast', ['message' => 'That product can’t be customised — showing the classic tee instead.', 'type' => 'info']);
                $product = null;
            }

            return view('customize.index', [
                'path' => 'garment', 'paths' => $paths,
                'productId' => $product?->id, 'color' => $request->query('color'),
                'cartItemId' => $cartItemId, 'designId' => $request->integer('design') ?: null,
            ]);
        }

        return view('customize.index', ['path' => null, 'paths' => $paths]);
    }

    private function enabledPaths(PricingService $pricing): array
    {
        $po = $pricing->rules()['printOnly']['paths'] ?? [];

        return array_filter(self::PATHS, fn ($v, $k) => $k === 'garment' || ! empty($po[$k]), ARRAY_FILTER_USE_BOTH);
    }
}
