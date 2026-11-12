<?php

namespace App\Models;

use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'order_type' => OrderType::class,
            'qty' => 'decimal:2',
            'config' => 'array',
            'breakdown' => 'array',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'priced' => 'boolean',
            'requires_quote' => 'boolean',
            'quote_reasons' => 'array',
            'layout_review' => 'boolean',
            'requires_artwork_approval' => 'boolean',
            'artwork_later' => 'boolean',
            'artwork' => 'array',
            'mockup' => 'array',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function savedDesign(): BelongsTo
    {
        return $this->belongsTo(SavedDesign::class);
    }
}
