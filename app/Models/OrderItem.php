<?php

namespace App\Models;

use App\Enums\ArtworkSummary;
use App\Enums\OrderType;
use App\Enums\PurchaseType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'purchase_type' => PurchaseType::class,
            'order_type' => OrderType::class,
            'qty' => 'decimal:2',
            'config' => 'array',
            'breakdown' => 'array',
            'quote_items' => 'array',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'requires_artwork_approval' => 'boolean',
            'mockup' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function artwork(): HasMany
    {
        return $this->hasMany(ArtworkFile::class);
    }

    public function artworkSummary(): ArtworkSummary
    {
        return ArtworkSummary::fromStatuses($this->artwork->pluck('status'), $this->requires_artwork_approval);
    }
}
