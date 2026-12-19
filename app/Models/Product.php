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
            'compare_at_price' => 'decimal:2',
            'featured' => 'boolean',
            'badges' => 'array',
            'sizes' => 'array',
            'options' => 'array',
            'customization' => 'array',
            'limits' => 'array',
            'specs' => 'array',
            'photos' => 'array',
            'photo_labels' => 'array',
            'photo_colors' => 'array',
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

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /** Reviews shown on the storefront (aggregate with "publishedReviews as review_count" / "as review_avg"). */
    public function publishedReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('published', true);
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

    /* ---------------- Discount ---------------- */

    /** On sale when an original (compare-at) price higher than the selling price is set. */
    public function onSale(): bool
    {
        return $this->compare_at_price !== null && (float) $this->compare_at_price > (float) $this->base_price;
    }

    /** Copy priced at the original price — run through PricingService to get the matching "was" price. */
    public function atOriginalPrice(): static
    {
        $copy = clone $this;
        $copy->base_price = $this->compare_at_price;

        return $copy;
    }

    /** Whole-number % saved between a was and now amount (null when there's no saving). */
    public static function percentOff(?float $was, ?float $now): ?int
    {
        if (! $was || $now === null || $was <= $now) {
            return null;
        }
        $pct = (int) round(($was - $now) / $was * 100);

        return $pct >= 1 ? $pct : null;
    }

    /** Photos uploaded by staff (storage "products/…"), in display order; the first is the main image. */
    public function uploadedPhotos(): array
    {
        return array_values(array_filter($this->photos ?? [], fn ($p) => is_string($p) && str_starts_with($p, 'products/')));
    }

    public function photoLabel(string $path): ?string
    {
        $label = trim((string) ($this->photo_labels[$path] ?? ''));

        return $label !== '' ? $label : null;
    }

    /** Colour code a photo is tagged with (null = shown for every colour). */
    public function photoColor(string $path): ?string
    {
        $code = trim((string) ($this->photo_colors[$path] ?? ''));

        return $code !== '' ? $code : null;
    }

    /**
     * Uploaded photos for one colour, in display order: photos tagged with that colour plus untagged ones.
     * When no photo is tagged with the colour (or no colour is given) every uploaded photo is returned,
     * so the gallery is never empty.
     */
    public function photosFor(?string $color): array
    {
        $uploads = $this->uploadedPhotos();
        if ($color === null || ! in_array($color, array_map(fn ($p) => $this->photoColor($p), $uploads), true)) {
            return $uploads;
        }

        return array_values(array_filter($uploads, fn ($p) => in_array($this->photoColor($p), [null, $color], true)));
    }

    /**
     * Ready-to-wear products with real photos show those instead of the generated mockup.
     * Custom-print products keep the mockup (it previews the print), with photos after it.
     */
    public function usesPhotosOnly(): bool
    {
        return $this->purchase_type === PurchaseType::Standard && $this->uploadedPhotos() !== [];
    }

    /** Main photo URL for cards / search when the product shows photos instead of a mockup. */
    public function mainPhotoUrl(): ?string
    {
        if (! $this->usesPhotosOnly()) {
            return null;
        }
        // The main colour's first photo (falls back to the first uploaded photo).
        $main = $this->relationLoaded('colors') ? $this->colors->first()?->code : null;

        return photo_url($this->photosFor($main)[0] ?? $this->uploadedPhotos()[0]);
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
