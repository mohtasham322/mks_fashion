<?php

namespace App\Services\Quotes;

use App\Enums\QuoteStatus;
use App\Events\QuoteRequested;
use App\Models\CartItem;
use App\Models\Quote;
use App\Models\Sequence;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Customers\CustomerResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Quote requests (port of api.js quotes.create + ui.cartLinesToQuote).
 * Phase 3: "request a quote" for cart lines that can't be checked out (quote / layout review).
 * Phase 4 adds the bulk-order form and the builder's "request layout review" on top of create().
 */
class QuoteService
{
    public function __construct(private CustomerResolver $customers, private CartService $cart) {}

    /**
     * @param  array{name: string, email: string, phone: string, company?: ?string, city: string, preferred?: string}  $contact
     * @param  list<array{product_id: ?int, name: string, order_type: string, unit: string, qty: float, config: ?array, mockup: ?array}>  $items
     * @param  list<array>  $files  artwork entries (cart artwork shape)
     */
    public function create(array $contact, array $items, array $files = [], ?string $deadline = null, ?string $instructions = null,
        string $source = 'website', bool $layoutReview = false, ?User $user = null): Quote
    {
        $quote = DB::transaction(function () use ($contact, $items, $files, $deadline, $instructions, $source, $layoutReview, $user) {
            $customer = $this->customers->resolve($contact, $user, ['city' => $contact['city'] ?? null, 'source' => 'quote request']);

            $quote = Quote::create([
                'number' => setting('store.quotePrefix', 'Q-').Sequence::next('quote', 2035),
                'user_id' => $customer->id,
                'status' => QuoteStatus::New,
                'contact' => $contact + ['preferred' => $contact['preferred'] ?? 'whatsapp'],
                'deadline' => $deadline ?: null,
                'instructions' => trim((string) $instructions) ?: null,
                'source' => $source,
                'layout_review' => $layoutReview,
            ]);

            foreach ($items as $sort => $i) {
                $quote->items()->create($i + ['sort' => $sort]);
            }
            foreach ($files as $f) {
                if (empty($f['fileName'])) {
                    continue;
                }
                $quote->files()->create([
                    'kind' => $f['kind'] ?? (! empty($f['designName']) ? 'design' : null),
                    'file_name' => $f['fileName'],
                    'file_path' => $f['path'] ?? null,
                    'file_size' => $f['fileSize'] ?? null,
                    'design_name' => $f['designName'] ?? null,
                    'width' => $f['width'] ?? null,
                    'height' => $f['height'] ?? null,
                    'dim_unit' => $f['dimUnit'] ?? null,
                    'qty' => $f['qty'] ?? null,
                ]);
            }

            $quote->recordStatus(QuoteStatus::New, ($layoutReview ? 'Layout review requested. ' : '').'Submitted from '.$source.'.', 'Customer');

            return $quote;
        });

        QuoteRequested::dispatch($quote);

        return $quote;
    }

    /**
     * Send the cart's quote-only lines (with their specs + artwork) as one quote request,
     * then remove them from the cart.
     *
     * @param  Collection<int, CartItem>  $lines
     */
    public function fromCartLines(Collection $lines, array $contact, ?string $deadline, ?string $notes, ?User $user): Quote
    {
        $items = $lines->map(fn (CartItem $i) => [
            'product_id' => $i->product_id,
            'name' => $i->product?->name ?? 'Item',
            'order_type' => $i->order_type->value,
            'unit' => $i->unit,
            'qty' => (float) $i->qty,
            'config' => ($i->config ?? []) + ['indicativeTotal' => $i->priced ? (float) $i->line_total : null, 'layoutReview' => $i->layout_review],
            'mockup' => $i->mockup,
        ])->all();
        $files = $lines->flatMap(fn (CartItem $i) => $i->artwork ?? [])->values()->all();
        $layoutReview = $lines->contains(fn (CartItem $i) => $i->layout_review);

        $quote = $this->create($contact, $items, $files, $deadline, $notes, 'cart', $layoutReview, $user);
        $this->cart->clearItems($lines->pluck('id')->all());

        return $quote;
    }
}
