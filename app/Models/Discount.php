<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => DiscountType::class,
            'value' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'active' => 'boolean',
            'expires_at' => 'date',
            'usage_count' => 'integer',
            'usage_limit' => 'integer',
        ];
    }

    /**
     * Null when the coupon can be applied to this subtotal, otherwise the reason it can't
     * (port of pricing-engine.js P.applyCoupon, plus a server-side usage-limit check).
     */
    public function rejectionReason(float $subtotal): ?string
    {
        $symbol = Setting::get('store.currencySymbol', 'Rs');

        return match (true) {
            ! $this->active => 'This coupon is not active.',
            $this->expires_at !== null && $this->expires_at->endOfDay()->isPast() => 'This coupon has expired.',
            $this->usage_limit !== null && $this->usage_count >= $this->usage_limit => 'This coupon has reached its usage limit.',
            (float) $this->min_subtotal > 0 && $subtotal < (float) $this->min_subtotal => 'Spend at least '.$symbol.' '.number_format((float) $this->min_subtotal).' to use this coupon.',
            default => null,
        };
    }

    public function amountFor(float $subtotal): float
    {
        $amount = $this->type === DiscountType::Percent
            ? round($subtotal * (float) $this->value / 100)
            : (float) $this->value;

        return min($amount, $subtotal);
    }

    /** [tone, label] for the admin list. */
    public function stateBadge(): array
    {
        return match (true) {
            ! $this->active => ['muted', 'Inactive'],
            $this->expires_at !== null && $this->expires_at->endOfDay()->isPast() => ['danger', 'Expired'],
            $this->usage_limit !== null && $this->usage_count >= $this->usage_limit => ['warn', 'Limit reached'],
            default => ['success', 'Active'],
        };
    }
}
