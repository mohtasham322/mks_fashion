<?php

namespace App\Models;

use App\Enums\ArtworkSummary;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * status (production), payment_status and artwork approval are independent tracks.
 */
class Order extends Model
{
    use HasStatusHistory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'contact' => 'array',
            'shipping_address' => 'array',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_total' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /* ---------------- Relations ---------------- */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort')->orderBy('id');
    }

    public function artwork(): HasMany
    {
        return $this->hasMany(ArtworkFile::class);
    }

    /** Quotes that were converted / checked out into this order. */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    /* ---------------- Derived ---------------- */

    public function artworkSummary(): ArtworkSummary
    {
        $required = $this->items->contains(fn (OrderItem $i) => $i->requires_artwork_approval);

        return ArtworkSummary::fromStatuses($this->artwork->pluck('status'), $required);
    }

    /**
     * Production quantities kept apart (port of api.js productionSummary()).
     *
     * @return array{garmentPcs: float, readyPcs: float, transferPcs: float, meters: float, quotedJobs: int, otherCustomPcs: float}
     */
    public function productionSummary(): array
    {
        return self::summariseItems($this->items);
    }

    /** @param iterable<OrderItem> $items */
    public static function summariseItems(iterable $items): array
    {
        $s = ['garmentPcs' => 0, 'readyPcs' => 0, 'transferPcs' => 0, 'meters' => 0, 'quotedJobs' => 0, 'otherCustomPcs' => 0];

        foreach ($items as $item) {
            $qty = (float) $item->qty;

            switch ($item->order_type) {
                case OrderType::Service:
                    break;
                case OrderType::Transfer:
                    $s['transferPcs'] += $qty;
                    break;
                case OrderType::Meter:
                    $s['meters'] += $qty;
                    break;
                case OrderType::Quote:
                    $s['quotedJobs']++;
                    break;
                case OrderType::Standard:
                    $s['readyPcs'] += $qty;
                    break;
                default: // Custom: printed garments (have sizes) vs other custom items
                    if (! empty($item->config['sizes'])) {
                        $s['garmentPcs'] += $qty;
                    } else {
                        $s['otherCustomPcs'] += $qty;
                    }
            }
        }

        $s['meters'] = round($s['meters'], 2);

        return $s;
    }
}
