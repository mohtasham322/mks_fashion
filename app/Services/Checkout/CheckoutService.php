<?php

namespace App\Services\Checkout;

use App\Enums\ArtworkStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PurchaseType;
use App\Enums\QuoteStatus;
use App\Events\OrderPlaced;
use App\Models\CartItem;
use App\Models\Discount;
use App\Models\InventoryLevel;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Quote;
use App\Models\Sequence;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Customers\CustomerResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Places an order from the current cart — port of api.js orders.create, with the server rules
 * from docs/LARAVEL-MAPPING.md §6:
 *  - every line is re-priced from the database before the order is written;
 *  - lines needing a quote / layout review are NOT ordered (they stay in the cart);
 *  - stock is decremented for ready-made lines only, under a row lock;
 *  - production, payment and artwork approval start as three independent statuses;
 *  - accepted quotes that are checked out become "converted".
 */
class CheckoutService
{
    public function __construct(private CartService $cart, private CustomerResolver $customers) {}

    /**
     * @param  array{contact: array{name: string, email: string, phone: string},
     *               shipping: array{address: string, city: string, postcode: ?string, country: string},
     *               shippingMethod: string, paymentMethod: string, notes: ?string}  $data
     */
    public function place(array $data, ?User $user = null): Order
    {
        $method = PaymentMethod::tryFrom($data['paymentMethod']);
        if (! $method || ! setting('store.payments.'.$method->value, false)) {
            throw new CartException('Choose an available payment method.');
        }
        $ship = ShippingMethod::query()->active()->firstWhere('code', $data['shippingMethod']);
        if (! $ship) {
            throw new CartException('Choose a delivery method.');
        }

        $items = $this->cart->items()->reject(fn (CartItem $i) => $i->requires_quote)->values();
        if ($items->isEmpty()) {
            throw new CartException('Your cart has no items ready for checkout.');
        }

        // Re-price every line from current rules; if anything changed, show the customer first.
        if ($this->repriceLines($items)) {
            throw new CartException('Prices or availability in your cart were updated. Please review your cart and place the order again.');
        }

        $totals = $this->cart->totals($ship->code);
        if ($totals['couponCode'] && $totals['couponError']) {
            throw new CartException('Coupon '.$totals['couponCode'].': '.$totals['couponError'].' Remove it in your cart to continue.');
        }

        $order = DB::transaction(function () use ($data, $user, $method, $ship, $items, $totals) {
            $customer = $this->customers->resolve($data['contact'], $user, $data['shipping'] + ['source' => 'checkout']);

            $this->decrementStock($items);
            if ($totals['discount'] > 0 && $totals['coupon']) {
                $this->useCoupon($totals['coupon']);
            }

            $number = setting('store.orderPrefix', 'MKS-').Sequence::next('order', 1049);

            $order = Order::create([
                'number' => $number,
                'user_id' => $customer->id,
                'status' => OrderStatus::PendingReview,
                'payment_status' => $method->initialPaymentStatus(),
                'payment_method' => $method,
                'shipping_method' => $ship->code,
                'contact' => $data['contact'],
                'shipping_address' => $data['shipping'],
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount'],
                'shipping_total' => $totals['shipping'],
                'total' => $totals['total'],
                'coupon_code' => $totals['discount'] > 0 ? $totals['couponCode'] : null,
                'customer_note' => trim((string) ($data['notes'] ?? '')) ?: null,
            ]);

            foreach ($items as $sort => $line) {
                $orderItem = $order->items()->create($this->orderItemAttributes($line, $sort));
                if ($orderItem->requires_artwork_approval) {
                    $this->createArtworkRecords($order, $orderItem, $line);
                }
                if ($line->quote_id) {
                    $this->convertQuote($line->quote, $order);
                }
            }

            $order->recordStatus(OrderStatus::PendingReview, 'Order placed on website.', 'Customer');

            // Ordered lines leave the cart; quote-only lines stay.
            $this->cart->clearItems($items->pluck('id')->all());
            $this->cart->removeCoupon();

            return $order;
        });

        OrderPlaced::dispatch($order);

        return $order;
    }

    /** @return bool true when at least one line changed (price, or it now needs a quote). */
    private function repriceLines(Collection $items): bool
    {
        $changed = false;
        foreach ($items as $line) {
            if ($line->order_type === OrderType::Quote) {
                if (! $line->quote || $line->quote->status !== QuoteStatus::Accepted) {
                    throw new CartException('Quote '.($line->config['quoteNumber'] ?? '').' is no longer accepted — remove it from your cart.');
                }

                continue;
            }

            // CartService::update() writes into this same model instance, so keep the old values first.
            $oldTotal = (float) $line->line_total;
            $oldQuote = (bool) $line->requires_quote;
            try {
                $fresh = $this->cart->update($line);
            } catch (CartException $e) {
                throw new CartException(($line->product?->name ?? 'An item').': '.$e->getMessage());
            }
            if ((float) $fresh->line_total !== $oldTotal || (bool) $fresh->requires_quote !== $oldQuote) {
                $changed = true;
            }
        }

        return $changed;
    }

    private function decrementStock(Collection $items): void
    {
        foreach ($items as $line) {
            $product = $line->product;
            if (! $product || $product->purchase_type !== PurchaseType::Standard || $line->order_type !== OrderType::Standard) {
                continue; // print-only and quoted lines never touch garment stock
            }
            $key = $product->stockKey($line->config ?? []);
            $level = $key
                ? InventoryLevel::query()->where('product_id', $product->id)->where('variant_key', $key)->lockForUpdate()->first()
                : null;
            if (! $level) {
                continue;
            }
            if ($level->qty < $line->qty) {
                throw new CartException($product->name.': only '.max(0, $level->qty).' left in this option.');
            }
            $level->decrement('qty', (int) $line->qty);
        }
    }

    private function useCoupon(Discount $coupon): void
    {
        $locked = Discount::query()->lockForUpdate()->find($coupon->id);
        if ($locked->usage_limit !== null && $locked->usage_count >= $locked->usage_limit) {
            throw new CartException('Coupon '.$locked->code.' has just reached its usage limit. Remove it in your cart to continue.');
        }
        $locked->increment('usage_count');
    }

    private function orderItemAttributes(CartItem $line, int $sort): array
    {
        $product = $line->product;
        $isQuote = $line->order_type === OrderType::Quote;

        return [
            'product_id' => $line->product_id,
            'quote_id' => $line->quote_id,
            'name' => $isQuote
                ? 'Quoted job '.($line->config['quoteNumber'] ?? '').' — '.collect($line->config['quoteItems'] ?? [])->pluck('name')->implode(', ')
                : ($product?->name ?? 'Item'),
            'purchase_type' => $product?->purchase_type?->value ?? PurchaseType::Custom->value,
            'order_type' => $line->order_type->value,
            'unit' => $line->unit,
            'qty' => $line->qty,
            'config' => $line->config,
            'breakdown' => $line->breakdown,
            'quote_items' => $isQuote ? ($line->config['quoteItems'] ?? null) : null,
            'batch_id' => $line->batch_id,
            'unit_price' => $line->unit_price,
            'line_total' => $line->line_total,
            'requires_artwork_approval' => $line->requires_artwork_approval,
            'notes' => $line->notes,
            'mockup' => $line->mockup,
            'sort' => $sort,
        ];
    }

    /** One artwork record per file (or one "awaiting upload" record when artwork follows later). */
    private function createArtworkRecords(Order $order, OrderItem $item, CartItem $line): void
    {
        $files = $line->artwork ?: [['area' => ($line->config['areas'][0] ?? 'main')]];

        foreach ($files as $f) {
            $hasFile = ! empty($f['fileName']);
            $status = $hasFile
                ? (! empty($f['preApproved']) ? ArtworkStatus::Approved : ArtworkStatus::InReview)
                : ArtworkStatus::AwaitingUpload;

            $artwork = $order->artwork()->create([
                'order_item_id' => $item->id,
                'user_id' => $order->user_id,
                'area' => $f['area'] ?? 'main',
                'kind' => $f['kind'] ?? null,
                'design_name' => $f['designName'] ?? null,
                'reference' => $f['ref'] ?? null,
                'width' => $f['width'] ?? null,
                'height' => $f['height'] ?? null,
                'dim_unit' => $f['dimUnit'] ?? null,
                'qty' => $f['qty'] ?? null,
                'file_name' => $f['fileName'] ?? null,
                'file_size' => $f['fileSize'] ?? null,
                'mime' => $f['type'] ?? null,
                // Uploads are stored once in artwork/uploads (private) and referenced, not moved,
                // so signed preview URLs already saved on cart / order lines keep working.
                'file_path' => $f['path'] ?? null,
                'preview_path' => \App\Support\PrivateFiles::previewUrl($f['path'] ?? null) ? ($f['path'] ?? null) : null,
                'status' => $status,
                'customer_notes' => $line->notes,
            ]);
            $artwork->recordStatus($status, $hasFile ? null : 'Artwork to follow.', 'System');
        }
    }

    private function convertQuote(?Quote $quote, Order $order): void
    {
        if (! $quote) {
            return;
        }
        $quote->update(['status' => QuoteStatus::Converted, 'order_id' => $order->id]);
        $quote->recordStatus(QuoteStatus::Converted, 'Checked out as order '.$order->number.'.', 'Customer');
    }
}
