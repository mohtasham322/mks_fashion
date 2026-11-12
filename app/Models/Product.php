<?php

namespace App\Models;

use App\Enums\CatalogStatus;
use App\Enums\OrderType;
use App\Enums\PricingModel;
use App\Enums\PurchaseType;
use App\Enums\StockStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'purchase_type' => PurchaseType::class,
            'pricing_model' => PricingModel::class,
            'status' => CatalogStatus::class,
            'base_price' => 'decimal:2',
            'featured' => 'boolean',
            'badges' => 'array',
            'sizes' => 'array',
            'options' => 'array',
            'customization' => 'array',
            'limits' => 'array',
            'specs' => 'array',
            'photos' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /* ---------------- Relations ---------------- */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function colors(): BelongsToMany
    {
        return $this->belongsToMany(Color::class)->withPivot('sort')->orderByPivot('sort');
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(InventoryLevel::class);
    }

    /* ---------------- Scopes ---------------- */

    public function scopeActive(Builder $query): void
    {
        $query->where('status', CatalogStatus::Active);
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->where('featured', true);
    }

    /* ---------------- Helpers ---------------- */

    public function isCustomizable(): bool
    {
        return ! empty($this->customization);
    }

    public function customizationMode(): ?string
    {
        return $this->customization['mode'] ?? null;
    }

    /** Same mapping as the prototype's orderTypeOf(). */
    public function orderType(): OrderType
    {
        if ($this->purchase_type === PurchaseType::Standard) {
            return OrderType::Standard;
        }

        return match ($this->customizationMode()) {
            'transfers' => OrderType::Transfer,
            'meter' => OrderType::Meter,
            default => OrderType::Custom,
        };
    }

    /**
     * Stock key used by inventory_levels.variant_key (port of api.js stockKey()):
     * garments → "color|firstSize"; others → value chosen for the product's FIRST option.
     */
    public function stockKey(array $config): ?string
    {
        if ($this->pricing_model === PricingModel::Garment) {
            $color = $config['color'] ?? null;
            $size = array_key_first($config['sizes'] ?? []);

            return $color && $size !== null ? $color.'|'.$size : null;
        }

        $firstOptionId = $this->options[0]['id'] ?? null;

        return $firstOptionId ? ($config['options'][$firstOptionId] ?? null) : null;
    }

    /** Port of pricing-engine.js P.stockStatus(). */
    public function stockStatus(?string $variantKey = null, int $lowThreshold = 5): StockStatus
    {
        if (in_array($this->availability, [StockStatus::MadeToOrder->value, StockStatus::QuoteOnly->value], true)) {
            return StockStatus::from($this->availability);
        }

        $custom = $this->purchase_type === PurchaseType::Custom;
        $levels = $this->relationLoaded('inventory') ? $this->inventory : $this->inventory()->get();

        if ($variantKey !== null) {
            $level = $levels->firstWhere('variant_key', $variantKey);
            if (! $level) {
                return $custom ? StockStatus::MadeToOrder : StockStatus::InStock;
            }
            if ($level->qty <= 0) {
                return $custom ? StockStatus::MadeToOrder : StockStatus::OutOfStock;
            }

            return $level->qty <= $lowThreshold ? StockStatus::LowStock : StockStatus::InStock;
        }

        if ($levels->isEmpty() || $custom) {
            return $custom ? StockStatus::MadeToOrder : StockStatus::InStock;
        }

        $total = (int) $levels->sum(fn (InventoryLevel $l) => max(0, $l->qty));

        return match (true) {
            $total <= 0 => StockStatus::OutOfStock,
            $total <= $lowThreshold * 3 => StockStatus::LowStock,
            default => StockStatus::InStock,
        };
    }
}
