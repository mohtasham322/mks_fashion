<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Services\Cart\CartService;
use Illuminate\View\View;

/**
 * Shared data for the storefront header + footer.
 * Values are memoised so the header and footer partials only query once per request.
 */
class StorefrontComposer
{
    private ?array $data = null;

    public function __construct(private CartService $cart) {}

    public function compose(View $view): void
    {
        $view->with($this->data ??= [
            'navCategories' => Category::active()->ordered()->get(),
            'announcement' => setting('home.announcement', []),
            'cartCount' => request()->hasSession() ? $this->cart->count() : 0,
        ]);
    }
}
