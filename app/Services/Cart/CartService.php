<?php

namespace App\Services\Cart;

use App\Enums\CatalogStatus;
use App\Enums\OrderType;
use App\Enums\PurchaseType;
use App\Enums\QuoteStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\ShippingMethod;
use App\Services\Pricing\PricingService;
use App\Support\Mockup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Server-side cart — port of api.js `api.cart` + buildLine().
 *
 * Rules:
 *  - every line price is recalculated here from the product + config (never trusted from the page);
 *  - ready-made lines are stock-checked; print-only and quoted lines never touch garment stock;
 *  - lines that need a quote / layout review stay in the cart but are excluded from checkout.
 *
 * Guests are identified by a random cart token kept in the session (survives login's session
 * regeneration); the guest cart is merged into the user's cart as soon as they are signed in.
 */
class CartService
{
    private const TOKEN_KEY = 'cart_token';

    private ?Cart $cart = null;

    public function __construct(private PricingService $pricing) {}

    /* ======================================================================
     * Cart lookup
     * ==================================================================== */

    public function current(bool $create = false): ?Cart
    {
        if ($this->cart) {
            return $this->cart;
        }

        $token = $this->token($create);
        $user = Auth::user();

        if ($user) {
            $cart = Cart::query()->firstWhere('user_id', $user->id);
            $guest = $token ? Cart::query()->whereNull('user_id')->where('session_id', $token)->first() : null;
            if ($guest) {
                $cart = $this->merge($guest, $cart, $user->id);
            }
            if (! $cart && $create) {
                $cart = Cart::create(['user_id' => $user->id]);
            }
        } else {
            $cart = $token ? Cart::query()->whereNull('user_id')->where('session_id', $token)->first() : null;
            if (! $cart && $create) {
                $cart = Cart::create(['session_id' => $token]);
            }
        }

        return $this->cart = $cart?->load('items.product.colors', 'items.product.inventory', 'items.product.category', 'items.quote');
    }

    /** @return Collection<int, CartItem> */
    public function items(): Collection
    {
        return $this->current()?->items ?? collect();
    }

    public function count(): float
    {
        return (float) $this->items()->sum(fn (CartItem $i) => PricingService::countUnits($i->unit, $i->order_type?->value, (float) $i->qty));
    }

    public function find(int|string $id): CartItem
    {
        $item = $this->items()->firstWhere('id', (int) $id);
        if (! $item) {
            throw new CartException('Item not found in cart.');
        }

        return $item;
    }

    private function token(bool $create): ?string
    {
        if (! request()->hasSession()) {
            return null;
        }
        $session = request()->session();
        if (! $session->has(self::TOKEN_KEY) && $create) {
            $session->put(self::TOKEN_KEY, (string) Str::uuid());
        }

        return $session->get(self::TOKEN_KEY);
    }

    /** Move a guest cart's lines into the user's cart (or adopt the guest cart). */
    private function merge(Cart $guest, ?Cart $userCart, int $userId): Cart
    {
        return DB::transaction(function () use ($guest, $userCart, $userId) {
            if (! $userCart) {
                $guest->update(['user_id' => $userId, 'session_id' => null]);

                return $guest;
            }
            $guest->items()->update(['cart_id' => $userCart->id]);
            if (! $userCart->coupon_code && $guest->coupon_code) {
                $userCart->update(['coupon_code' => $guest->coupon_code]);
            }
            $guest->delete();

            return $userCart;
        });
    }

    private function refresh(): void
    {
        $this->cart = null;
    }

    /* ======================================================================
     * Line building (api.js buildLine)
     * ==================================================================== */

    /**
     * @param  array{config?: array, artwork?: array, artworkLater?: bool, notes?: string, batchId?: string, savedDesignId?: int}  $payload
     * @return array<string, mixed> CartItem attributes
     */
    public function buildLine(Product $product, array $payload): array
    {
        $config = $payload['config'] ?? [];
        if (empty($config['options'])) {
            $config['options'] = PricingService::defaultOptions($product);
        }

        $est = $this->pricing->estimate($product, $config);
        if (empty($est['valid'])) {
            throw new CartException($est['errors'][0] ?? 'Please check the item options.');
        }

        $orderType = $product->orderType();
        $printOnly = $orderType->isPrintOnly();

        // Print-only artwork keeps its print specification (design name/ref, size, unit, quantity)
        $artwork = array_map(fn (array $a) => array_intersect_key($a, array_flip([
            'area', 'fileName', 'fileSize', 'type', 'path', 'preview', 'scale', 'offsetY',
            'kind', 'designName', 'ref', 'width', 'height', 'dimUnit', 'qty', 'preApproved',
        ])), $payload['artwork'] ?? []);

        $artMap = [];
        foreach ($artwork as $a) {
            if (empty($a['preview'])) {
                continue;
            }
            if ($printOnly) {
                $artMap['main'] ??= ['src' => $a['preview'], 'scale' => 0.9];
            } else {
                $artMap[$a['area'] ?? 'front'] = ['src' => $a['preview'], 'scale' => $a['scale'] ?? null, 'offsetY' => $a['offsetY'] ?? null];
            }
        }
        $spec = Mockup::forProduct($product);

        return [
            'product_id' => $product->id,
            'batch_id' => $payload['batchId'] ?? null,
            'saved_design_id' => $payload['savedDesignId'] ?? null,
            'order_type' => $orderType->value,
            'unit' => $est['unit'] ?? 'pcs',
            'qty' => $est['qty'],
            'config' => $config,
            'unit_price' => $est['unitAvg'],
            'line_total' => $est['total'],
            'priced' => ($est['priced'] ?? true) !== false,
            'breakdown' => [
                'lines' => $est['lines'], 'perUnit' => $est['perUnit'], 'setupFees' => $est['setupFees'],
                'tierDiscount' => $est['tierDiscount'], 'tier' => $est['tier'],
                'band' => $est['band'] ?? null, 'ppm' => $est['ppm'] ?? null,
            ],
            'requires_quote' => (bool) $est['requiresQuote'],
            'quote_reasons' => $est['quoteReasons'],
            'layout_review' => ! empty($est['layoutReview']),
            'requires_artwork_approval' => (bool) $est['requiresArtworkApproval'],
            'artwork' => $artwork,
            'artwork_later' => ! empty($payload['artworkLater']) && $product->purchase_type === PurchaseType::Custom,
            'notes' => trim((string) ($payload['notes'] ?? '')) ?: null,
            'mockup' => [
                'kind' => $spec['kind'], 'color' => $config['color'] ?? $spec['color'], 'graphic' => $product->graphic ?: $spec['graphic'], 'art' => $artMap,
                // Ready-to-wear with real photos: snapshot the main photo (copied onto the order line at checkout).
                'photo' => $product->usesPhotosOnly() ? $product->uploadedPhotos()[0] : null,
            ],
        ];
    }

    private function assertAvailable(?Product $product): Product
    {
        if (! $product || $product->status !== CatalogStatus::Active) {
            throw new CartException('This product is no longer available.');
        }

        return $product;
    }

    /** Ready-made stock check (api.js add/update). */
    private function assertStock(Product $product, array $line): void
    {
        if ($product->purchase_type !== PurchaseType::Standard) {
            return;
        }
        $key = $product->stockKey($line['config']);
        $level = $key ? $product->inventory()->where('variant_key', $key)->first() : null;
        if ($level && $level->qty < $line['qty']) {
            throw new CartException($level->qty <= 0 ? 'Sorry, this option is out of stock.' : 'Only '.$level->qty.' left in this option.');
        }
    }

    /* ======================================================================
     * Mutations
     * ==================================================================== */

    public function add(Product $product, array $payload): CartItem
    {
        $product = $this->assertAvailable($product);
        $line = $this->buildLine($product, $payload);
        $cart = $this->current(create: true);

        // Same ready-made product + colour + options + size → merge quantities
        $existing = $product->purchase_type === PurchaseType::Standard
            ? $cart->items->first(fn (CartItem $i) => $this->sameStandardLine($i, $line))
            : null;

        if ($existing) {
            $config = $existing->config;
            $sizes = $config['sizes'] ?? [];
            foreach ($line['config']['sizes'] ?? [] as $s => $q) {
                $sizes[$s] = ($sizes[$s] ?? 0) + $q;
            }
            $config['sizes'] = $sizes;
            if (! $sizes) {
                $config['qty'] = ($config['qty'] ?? 0) + $line['qty'];
            }
            $line = $this->buildLine($product, ['config' => $config]);
            $this->assertStock($product, $line);
            $existing->update($line);
            $item = $existing;
        } else {
            $this->assertStock($product, $line);
            $item = $cart->items()->create($line);
        }

        $this->refresh();

        return $item;
    }

    /**
     * Several designs added together (print-only builder). Each design stays its own line;
     * all lines are validated first and nothing is added if any line is invalid.
     *
     * @param  list<array{product: Product, payload: array}>  $entries
     * @return Collection<int, CartItem>
     */
    public function addMany(array $entries): Collection
    {
        $batchId = 'batch-'.Str::lower(Str::random(10));
        $lines = [];
        foreach ($entries as $n => $e) {
            $product = $this->assertAvailable($e['product']);
            try {
                $lines[] = $this->buildLine($product, ['batchId' => $batchId] + $e['payload']);
            } catch (CartException $ex) {
                throw new CartException('Design '.($n + 1).': '.$ex->getMessage());
            }
        }
        $cart = $this->current(create: true);
        $items = DB::transaction(fn () => collect($lines)->map(fn ($l) => $cart->items()->create($l)));
        $this->refresh();

        return $items;
    }

    /** Rebuild a line with a config patch (colour / size / options / qty). Quoted jobs are fixed. */
    public function update(CartItem $item, array $configPatch = [], ?string $notes = null): CartItem
    {
        if ($item->order_type === OrderType::Quote) {
            throw new CartException('Quoted jobs can’t be edited in the cart — remove it and ask for a revised quote.');
        }
        $product = $this->assertAvailable($item->product);
        $config = array_merge($item->config ?? [], $configPatch);

        $line = $this->buildLine($product, [
            'config' => $config,
            'artwork' => $item->artwork ?? [],
            'artworkLater' => $item->artwork_later,
            'notes' => $notes ?? $item->notes,
            'batchId' => $item->batch_id,
            'savedDesignId' => $item->saved_design_id,
        ]);
        $this->assertStock($product, $line);
        $item->update($line);
        $this->refresh();

        return $item->fresh();
    }

    /** Replace a line completely (builder "Update cart item": new config, artwork and notes). */
    public function replace(CartItem $item, array $payload): CartItem
    {
        if ($item->order_type === OrderType::Quote) {
            throw new CartException('Quoted jobs can’t be edited.');
        }
        $product = $this->assertAvailable($item->product);
        $line = $this->buildLine($product, $payload + ['batchId' => $item->batch_id]);
        $this->assertStock($product, $line);
        $item->update($line);
        $this->refresh();

        return $item->fresh();
    }

    /**
     * Put a previous order's lines back in the cart at today's prices (api.js orders.reorder).
     * Quoted jobs and unavailable products are skipped.
     *
     * @return array{added: int, skipped: list<string>}
     */
    public function reorder(\App\Models\Order $order): array
    {
        $order->loadMissing('items.product', 'artwork');
        $added = 0;
        $skipped = [];

        foreach ($order->items as $i) {
            $p = $i->product;
            if (! $p || $p->status !== CatalogStatus::Active || $i->quote_id || in_array($i->order_type, [OrderType::Quote, OrderType::Service], true)) {
                $skipped[] = $i->name;

                continue;
            }
            $files = $order->artwork->where('order_item_id', $i->id)->filter(fn ($a) => $a->file_name)->map(fn ($a) => [
                'area' => $a->area, 'fileName' => $a->file_name, 'fileSize' => $a->file_size, 'type' => $a->mime,
                'path' => $a->file_path, 'preview' => \App\Support\PrivateFiles::previewUrl($a->preview_path ?? $a->file_path),
                'kind' => $a->kind, 'designName' => $a->design_name, 'ref' => $a->reference,
                'width' => $a->width ? (float) $a->width : null, 'height' => $a->height ? (float) $a->height : null,
                'dimUnit' => $a->dim_unit, 'qty' => $a->qty,
                // Artwork approved on the earlier order doesn't need a new proof
                'preApproved' => $a->status === \App\Enums\ArtworkStatus::Approved,
            ])->values()->all();

            try {
                $this->add($p, [
                    'config' => $i->config ?? [],
                    'artwork' => $files,
                    'notes' => 'Reorder of '.$order->number.($i->notes ? ' — '.$i->notes : ''),
                ]);
                $added++;
            } catch (CartException) {
                $skipped[] = $i->name;
            }
        }

        return ['added' => $added, 'skipped' => $skipped];
    }

    /** Set the quantity of a single-size / single-qty line (cart steppers). */
    public function setQty(CartItem $item, int $qty): CartItem
    {
        $qty = max(1, $qty);
        $cfg = $item->config ?? [];

        if (! empty($cfg['sizes']) && count($cfg['sizes']) === 1) {
            return $this->update($item, ['sizes' => [array_key_first($cfg['sizes']) => $qty]]);
        }

        return $this->update($item, ['qty' => $qty]);
    }

    /** @return array Snapshot that restore() can put back (undo). */
    public function remove(CartItem $item): array
    {
        $snapshot = $item->only([
            'product_id', 'quote_id', 'saved_design_id', 'batch_id', 'order_type', 'unit', 'qty', 'config', 'breakdown',
            'unit_price', 'line_total', 'priced', 'requires_quote', 'quote_reasons', 'layout_review',
            'requires_artwork_approval', 'artwork_later', 'artwork', 'notes', 'mockup',
        ]);
        $snapshot['order_type'] = $item->order_type?->value;
        $item->delete();
        $cart = $this->current();
        if ($cart && $cart->items()->doesntExist()) {
            $cart->update(['coupon_code' => null]);
        }
        $this->refresh();

        return $snapshot;
    }

    public function restore(array $snapshot): void
    {
        $cart = $this->current(create: true);
        if (! empty($snapshot['quote_id']) && $cart->items()->where('quote_id', $snapshot['quote_id'])->exists()) {
            return;
        }
        $cart->items()->create($snapshot);
        $this->refresh();
    }

    /** @param list<int> $ids */
    public function clearItems(array $ids): void
    {
        $cart = $this->current();
        if (! $cart) {
            return;
        }
        $cart->items()->whereIn('id', $ids)->delete();
        if ($cart->items()->doesntExist()) {
            $cart->update(['coupon_code' => null]);
        }
        $this->refresh();
    }

    /* ---------------- coupons ---------------- */

    public function applyCoupon(string $code): Discount
    {
        $code = Str::upper(trim($code));
        if ($code === '') {
            throw new CartException('Enter a coupon code.');
        }
        $discount = Discount::query()->firstWhere('code', $code);
        if (! $discount) {
            throw new CartException('We couldn’t find the code “'.$code.'”.');
        }
        if ($reason = $discount->rejectionReason($this->totals()['subtotal'])) {
            throw new CartException($reason);
        }
        $this->current(create: true)->update(['coupon_code' => $code]);
        $this->refresh();

        return $discount;
    }

    public function removeCoupon(): void
    {
        $this->current()?->update(['coupon_code' => null]);
        $this->refresh();
    }

    /* ---------------- quotes ---------------- */

    /**
     * An ACCEPTED quote becomes one fixed-price cart line ("quoted job").
     * The price comes from the stored quote, never from the page. Delivery is chosen at checkout.
     */
    public function addQuote(Quote $quote): CartItem
    {
        $quote->loadMissing('items', 'lines', 'files');
        if ($quote->status !== QuoteStatus::Accepted) {
            throw new CartException('Accept the quote before adding it to your cart.');
        }
        $cart = $this->current(create: true);
        if ($cart->items->contains('quote_id', $quote->id)) {
            throw new CartException('This quote is already in your cart.');
        }

        $total = $quote->cartLineTotal();
        $first = $quote->items->first();
        $item = $cart->items()->create([
            'product_id' => $first?->product_id,
            'quote_id' => $quote->id,
            'order_type' => OrderType::Quote->value,
            'unit' => 'job',
            'qty' => 1,
            'config' => ['quoteNumber' => $quote->number, 'quoteItems' => $quote->items->map(fn ($i) => [
                'product_id' => $i->product_id, 'name' => $i->name, 'order_type' => $i->order_type?->value,
                'unit' => $i->unit, 'qty' => (float) $i->qty, 'config' => $i->config, 'mockup' => $i->mockup,
            ])->all()],
            'unit_price' => $total,
            'line_total' => $total,
            'priced' => true,
            'breakdown' => [
                'lines' => $quote->lines->map(fn (QuoteLine $l) => [
                    'label' => $l->label.' ('.fmt_qty($l->qty).($l->unit_label ? ' '.$l->unit_label : '').' × '.money($l->unit_price).')',
                    'amount' => $l->lineTotal(),
                ])->all(),
                'tierDiscount' => (float) $quote->draft_discount,
                'setupFees' => 0,
            ],
            'requires_quote' => false,
            'quote_reasons' => [],
            'layout_review' => false,
            'requires_artwork_approval' => true,
            'artwork' => $quote->files->map(fn ($f) => [
                'area' => 'design', 'kind' => $f->kind ?: 'design', 'fileName' => $f->file_name, 'path' => $f->file_path,
                'designName' => $f->design_name, 'width' => $f->width ? (float) $f->width : null, 'height' => $f->height ? (float) $f->height : null,
                'dimUnit' => $f->dim_unit, 'qty' => $f->qty, 'preApproved' => false,
            ])->all(),
            'artwork_later' => false,
            'notes' => $quote->instructions,
            'mockup' => $first?->mockup ?? ['kind' => 'sheet', 'color' => 'clear'],
        ]);
        $this->refresh();

        return $item;
    }

    /* ======================================================================
     * Totals (P.cartTotals)
     * ==================================================================== */

    /**
     * @return array{itemCount: float, orderableCount: int, quoteCount: int, artworkCount: int, subtotal: float,
     *               discount: float, coupon: ?Discount, couponCode: ?string, couponError: ?string,
     *               shipping: float, shippingKnown: bool, shippingMethod: ?ShippingMethod, total: float}
     */
    public function totals(?string $shippingCode = null): array
    {
        $items = $this->items();
        $orderable = $items->reject(fn (CartItem $i) => $i->requires_quote);
        $subtotal = (float) $orderable->sum(fn (CartItem $i) => (float) $i->line_total);

        $code = $this->current()?->coupon_code;
        $coupon = $code ? Discount::query()->firstWhere('code', $code) : null;
        $couponError = null;
        $discount = 0.0;
        if ($code) {
            $couponError = $coupon ? $coupon->rejectionReason($subtotal) : 'This coupon is no longer available.';
            if (! $couponError) {
                $discount = $coupon->amountFor($subtotal);
            }
        }

        $ship = $shippingCode ? ShippingMethod::query()->active()->firstWhere('code', $shippingCode) : null;
        $shipping = $ship ? (float) $ship->fee : 0.0;

        return [
            'itemCount' => $this->count(),
            'orderableCount' => $orderable->count(),
            'quoteCount' => $items->count() - $orderable->count(),
            'artworkCount' => $orderable->filter(fn (CartItem $i) => $i->requires_artwork_approval)->count(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon,
            'couponCode' => $code,
            'couponError' => $couponError,
            'shipping' => $shipping,
            'shippingKnown' => (bool) $ship,
            'shippingMethod' => $ship,
            'total' => max(0, $subtotal - $discount + $shipping),
        ];
    }

    /* ---------------- helpers ---------------- */

    private function sameStandardLine(CartItem $a, array $b): bool
    {
        $ac = $a->config ?? [];
        $bc = $b['config'];

        return $a->order_type === OrderType::Standard
            && $a->product_id === $b['product_id']
            && ($ac['options'] ?? []) == ($bc['options'] ?? [])
            && ($ac['color'] ?? null) === ($bc['color'] ?? null)
            && array_keys($ac['sizes'] ?? []) === array_keys($bc['sizes'] ?? []);
    }
}
