<?php

namespace App\Services\Admin;

use App\Enums\ArtworkStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Events\QuoteSent;
use App\Models\Order;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\Sequence;
use App\Models\User;
use App\Services\Cart\CartException;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\PrintPricingService as PP;
use App\Support\Mockup;
use App\Support\PrivateFiles;
use Illuminate\Support\Facades\DB;

/** Staff quote handling (api.js quotes.saveDraft / setStatus / convert + admin "prefill from online pricing"). */
class QuoteWorkflow
{
    public function __construct(private PricingService $pricing) {}

    /**
     * @param  list<array{label: string, qty: float|string, unit: float|string, unitLabel?: ?string}>  $lines
     */
    public function saveDraft(Quote $quote, array $lines, float $discount, float $shipping, int $validDays, ?string $message, User $staff): void
    {
        if (in_array($quote->status, [QuoteStatus::Converted, QuoteStatus::Rejected], true)) {
            throw new CartException('This quote is closed and can no longer be edited.');
        }
        foreach ($lines as $l) {
            if (trim((string) $l['label']) === '' || ! ((float) $l['qty'] > 0)) {
                throw new CartException('Every line needs a description and a quantity above 0.');
            }
        }

        DB::transaction(function () use ($quote, $lines, $discount, $shipping, $validDays, $message, $staff) {
            $quote->lines()->delete();
            foreach (array_values($lines) as $i => $l) {
                $quote->lines()->create([
                    'label' => trim($l['label']), 'qty' => (float) $l['qty'], 'unit_price' => max(0, (float) $l['unit']),
                    'unit_label' => ($l['unitLabel'] ?? '') ?: null, 'sort' => $i,
                ]);
            }
            $quote->update([
                'draft_started_at' => $quote->draft_started_at ?? now(),
                'draft_discount' => max(0, $discount),
                'draft_shipping' => max(0, $shipping),
                'valid_days' => max(1, $validDays),
                'draft_message' => trim((string) $message) ?: null,
            ]);
            if ($quote->status === QuoteStatus::New) {
                $quote->update(['status' => QuoteStatus::Reviewing]);
                $quote->recordStatus(QuoteStatus::Reviewing, 'Draft quote started.', $staff);
            }
        });
    }

    public function send(Quote $quote, User $staff): void
    {
        if ($quote->lines()->doesntExist()) {
            throw new CartException('Add at least one line to the draft quote before sending it.');
        }
        DB::transaction(function () use ($quote, $staff) {
            $quote->update(['status' => QuoteStatus::Quoted, 'quoted_at' => now()]);
            $quote->recordStatus(QuoteStatus::Quoted, 'Quote sent to customer.', $staff);
        });
        QuoteSent::dispatch($quote);
    }

    public function setStatus(Quote $quote, QuoteStatus $status, ?string $note, User $staff): void
    {
        if ($status === QuoteStatus::Rejected && mb_strlen(trim((string) $note)) < 3) {
            throw new CartException('Add a short reason for the customer.');
        }
        DB::transaction(function () use ($quote, $status, $note, $staff) {
            $quote->update(['status' => $status]);
            $quote->recordStatus($status, trim((string) $note) ?: null, $staff);
        });
        if ($status === QuoteStatus::Rejected) {
            QuoteSent::dispatch($quote);
        }
    }

    /**
     * Draft lines from online pricing (quote.js "Prefill from online pricing").
     *
     * @return list<array{label: string, qty: float, unit: float, unitLabel: ?string}>
     */
    public function prefillLines(Quote $quote): array
    {
        $rules = $this->pricing->rules();
        $pp = $this->pricing->print();
        $lines = [];

        foreach ($quote->items()->with('product')->get() as $i) {
            $p = $i->product;
            $c = $i->config ?? [];
            if (! $p) {
                $lines[] = ['label' => $i->name, 'qty' => (float) $i->qty ?: 1, 'unit' => 0, 'unitLabel' => null];

                continue;
            }
            if ($i->order_type === OrderType::Meter) {
                $mat = $pp->material($c['material'] ?? null);
                $rw = $pp->rollWidth($c['rollWidth'] ?? null);
                $lines[] = [
                    'label' => 'Printing by the metre — '.($mat['label'] ?? '').', '.($rw ? fmt_qty($rw['widthCm']).' cm roll' : '').(($c['artworkMode'] ?? '') === 'individual' ? ' (length after layout review)' : ''),
                    'qty' => (float) ($c['length'] ?? 0) ?: 1, 'unit' => (float) ($pp->pricePerMeter($c['material'] ?? null, $c['rollWidth'] ?? null) ?? 0), 'unitLabel' => 'linear m',
                ];
                $arr = $rules['printOnly']['meter']['arrangement'] ?? [];
                if (! empty($c['arrangement']) && ! empty($arr['enabled'])) {
                    $n = count($c['designs'] ?? []);
                    $lines[] = ['label' => $arr['label'].' ('.plural($n, 'design').')', 'qty' => 1, 'unit' => $arr['flatFee'] + $arr['perDesignFee'] * $n, 'unitLabel' => 'job'];
                }

                continue;
            }
            if ($i->order_type === OrderType::Transfer) {
                $et = $this->pricing->estimate($p, $c);
                $d = $c['design'] ?? [];
                $lines[] = [
                    'label' => 'DTF transfers / print stickers — '.(($d['name'] ?? '') ?: 'design').' '.PP::dimText($d['width'] ?? 0, $d['height'] ?? 0, $d['unit'] ?? 'cm').(! empty($et['band']) ? '' : ' (oversize — price manually)'),
                    'qty' => (float) ($c['qty'] ?? $i->qty), 'unit' => ! empty($et['valid']) && ! empty($et['band']) ? round($et['total'] / max(1, $et['qty']), 2) : 0, 'unitLabel' => null,
                ];

                continue;
            }
            $cfg = $c;
            if (($cfg['method'] ?? null) === 'advise') {
                $cfg['method'] = $p->customization['methods'][0] ?? null;
            }
            $est = $this->pricing->estimate($p, $cfg);
            $perPiece = $est['qty'] ? round(($est['total'] - $est['setupFees']) / $est['qty']) : 0;
            $lines[] = [
                'label' => $i->name.(! empty($c['color']) ? ', '.Mockup::colorName($c['color']) : '').' ('.fmt_qty($i->qty).' pcs)',
                'qty' => (float) ($est['qty'] ?: $i->qty), 'unit' => $perPiece, 'unitLabel' => null,
            ];
            if ($est['setupFees']) {
                $lines[] = ['label' => 'Setup fee', 'qty' => 1, 'unit' => $est['setupFees'], 'unitLabel' => 'job'];
            }
        }

        return $lines;
    }

    /** Convert a quote into a confirmed order (api.js quotes.convert). */
    public function convert(Quote $quote, User $staff): Order
    {
        $quote->loadMissing('items', 'lines', 'files', 'customer');
        if ($quote->lines->isEmpty()) {
            throw new CartException('Create a draft quote before converting it to an order.');
        }
        if ($quote->status === QuoteStatus::Converted) {
            throw new CartException('This quote was already converted.');
        }
        if (! $quote->user_id) {
            throw new CartException('This quote has no customer record.');
        }

        return DB::transaction(function () use ($quote, $staff) {
            $sub = $quote->draftSubtotal();
            $discount = (float) $quote->draft_discount;
            $shipping = (float) $quote->draft_shipping;
            /** @var QuoteItem|null $first */
            $first = $quote->items->first();

            $order = Order::create([
                'number' => setting('store.orderPrefix', 'MKS-').Sequence::next('order', 1049),
                'user_id' => $quote->user_id,
                'status' => OrderStatus::Confirmed,
                'payment_status' => PaymentStatus::Unpaid,
                'payment_method' => PaymentMethod::BankTransfer,
                'shipping_method' => 'standard',
                'contact' => array_intersect_key($quote->contact ?? [], array_flip(['name', 'email', 'phone'])),
                'shipping_address' => $quote->customer?->address ? [
                    'address' => $quote->customer->address, 'city' => $quote->customer->city, 'postcode' => $quote->customer->postcode, 'country' => $quote->customer->country,
                ] : null,
                'subtotal' => $sub,
                'discount_total' => $discount,
                'shipping_total' => $shipping,
                'total' => max(0, $sub - $discount + $shipping),
                'customer_note' => $quote->instructions,
            ]);

            // First line carries the quoted job's structured spec; extra lines are services / fees.
            $mainItem = null;
            foreach ($quote->lines as $n => $l) {
                $main = $n === 0;
                $type = $main ? ($first?->order_type ?? OrderType::Custom) : OrderType::Service;
                $unit = $l->unit_label === 'linear m' ? 'm' : ($main ? ($first?->unit ?? 'pcs') : 'job');
                $cfg = $main && $first?->config ? $first->config : null;
                if ($cfg && $type === OrderType::Meter) {
                    $cfg['length'] = (float) $l->qty ?: ($cfg['length'] ?? 0);
                }
                $item = $order->items()->create([
                    'product_id' => $main ? $first?->product_id : null,
                    'quote_id' => $quote->id,
                    'name' => $l->label,
                    'purchase_type' => 'custom',
                    'order_type' => $type->value,
                    'unit' => $unit,
                    'qty' => (float) $l->qty ?: 1,
                    'config' => $cfg,
                    'quote_items' => $main ? $quote->items->map->only(['product_id', 'name', 'order_type', 'unit', 'qty', 'config', 'mockup'])->all() : null,
                    'unit_price' => $l->unit_price,
                    'line_total' => $l->lineTotal(),
                    'requires_artwork_approval' => $main,
                    'mockup' => $main ? $first?->mockup : null,
                    'sort' => $n,
                ]);
                $mainItem ??= $item;
            }

            // Carry quote artwork over as artwork records on the main line
            foreach ($quote->files as $f) {
                $aw = $order->artwork()->create([
                    'order_item_id' => $mainItem->id,
                    'user_id' => $quote->user_id,
                    'area' => $f->design_name ? 'design' : ($first?->config['areas'][0] ?? 'main'),
                    'kind' => $f->kind ?: ($f->design_name ? 'design' : null),
                    'design_name' => $f->design_name,
                    'width' => $f->width, 'height' => $f->height, 'dim_unit' => $f->dim_unit, 'qty' => $f->qty,
                    'file_name' => $f->file_name, 'file_size' => $f->file_size, 'file_path' => $f->file_path,
                    'preview_path' => PrivateFiles::previewUrl($f->file_path) ? $f->file_path : null,
                    'status' => ArtworkStatus::InReview,
                    'customer_notes' => $quote->instructions,
                ]);
                $aw->recordStatus(ArtworkStatus::InReview, 'From quote '.$quote->number.'.', 'System');
            }

            $order->addInternalNote('Created from quote '.$quote->number.'.', 'System');
            $order->recordStatus(OrderStatus::Confirmed, 'Converted from quote '.$quote->number.'.', $staff);
            $quote->update(['status' => QuoteStatus::Converted, 'order_id' => $order->id]);
            $quote->recordStatus(QuoteStatus::Converted, 'Order '.$order->number.' created.', $staff);

            return $order;
        });
    }
}
