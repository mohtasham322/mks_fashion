<?php

namespace App\Livewire\Shop;

use App\Enums\PricingModel;
use App\Enums\PurchaseType;
use App\Enums\StockStatus;
use App\Livewire\Concerns\TracksMeta;
use App\Models\Product;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Pricing\PricingService;
use App\Support\Links;
use App\Support\MetaPixel;
use App\Support\Mockup;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Product detail purchase panel + gallery (port of pages/product.js).
 * Colour / size / options / quantity are server state; every price shown is recalculated by PricingService.
 */
class ProductDetail extends Component
{
    use TracksMeta;

    #[Locked]
    public Product $product;

    public ?string $color = null;

    public ?string $size = null;

    public int $qty = 1;

    /** @var array<string, string> option id => value id */
    public array $options = [];

    /** Published review summary (shown under the title; reviews themselves are in ProductReviews). */
    #[Locked]
    public int $reviewCount = 0;

    #[Locked]
    public float $reviewAvg = 0;

    public function mount(Product $product): void
    {
        $this->reviewCount = (int) ($product->review_count ?? $product->publishedReviews()->count());
        $this->reviewAvg = round((float) ($product->review_avg ?? $product->publishedReviews()->avg('rating')), 1);
        $this->product = $product->loadMissing(['category', 'colors', 'inventory']);
        $codes = $this->product->colors->pluck('code')->all();
        // Read ?color= here, not as a prop: a prop is assigned to the typed $color property
        // before mount(), so a crafted array value (?color[]=x) would throw.
        $color = request()->query('color');
        $color = is_string($color) ? $color : null;
        $this->color = $color && in_array($color, $codes, true) ? $color : ($codes[0] ?? null);
        $this->options = PricingService::defaultOptions($this->product);
    }

    public function updatedColor(): void
    {
        // A size that is out of stock in the new colour is deselected (drawSizes()).
        if ($this->size !== null && $this->sizeStock($this->size) === 0) {
            $this->size = null;
        }
    }

    public function updatedQty(): void
    {
        $this->qty = max(1, min(999, (int) $this->qty));
    }

    public function step(int $delta): void
    {
        $this->qty = max(1, min($this->maxQty(), $this->qty + $delta));
    }

    public function addToCart(): void
    {
        if ($this->isGarment() && $this->size === null) {
            $this->addError('size', 'Choose a size before adding to cart.');

            return;
        }
        $this->resetErrorBag();

        $cart = app(CartService::class);
        try {
            $item = $cart->add($this->product, ['config' => $this->config()]);
        } catch (CartException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        // Value of what was just added (the line may have merged with one already in the cart).
        $this->trackMeta('AddToCart', MetaPixel::productData($this->product, (float) $item->unit_price * $this->qty, $this->qty));
        $this->dispatch('cart-updated', count: $cart->count());
        $this->dispatch('toast',
            message: $this->product->name.' added to cart.',
            type: 'success',
            action: ['label' => 'View cart', 'href' => route('cart')],
        );
    }

    public function render()
    {
        $p = $this->product;
        $pricing = app(PricingService::class);
        $rules = $pricing->rules();
        $custom = $p->purchase_type === PurchaseType::Custom;
        $garment = $this->isGarment();
        $mode = $p->customizationMode();
        $printMode = in_array($mode, ['transfers', 'meter'], true) ? $mode : null;
        $threshold = (int) setting('store.lowStockThreshold', 5);
        $from = $pricing->fromPrice($p);

        // ---------- price ----------
        $priceMain = '';
        $priceNote = '';
        if ($printMode) {
            $priceMain = 'From '.money($from['amount']);
            $priceSuffix = $from['short'];
            $priceNote = $printMode === 'meter' ? 'Indicative — depends on material, roll width and length' : 'Indicative — depends on print size, material and quantity';
        } elseif ($custom) {
            $cfg = array_merge($this->config(), ['sizes' => null, 'qty' => 1]);
            $est = $pricing->estimate($p, $cfg);
            $priceMain = money($est['gross']);
            if ($p->onSale()) {
                // Same configuration priced at the original garment price (print cost is not discounted).
                [$wasAmount, $nowAmount] = [$pricing->estimate($p->atOriginalPrice(), $cfg)['gross'], $est['gross']];
            }
            $priceNote = $garment
                ? 'Indicative per piece with one front DTF print (garment '.money((float) $p->base_price + PricingService::optionDelta($p, $this->options)).' + print)'
                : 'Indicative per piece, before quantity discount';
        } else {
            $est = $pricing->estimate($p, $this->config());
            $nowAmount = $est['qty'] ? round($est['total'] / $est['qty']) : $est['gross'];
            $priceMain = money($nowAmount);
            if ($p->onSale()) {
                $was = $pricing->estimate($p->atOriginalPrice(), $this->config());
                $wasAmount = $was['qty'] ? round($was['total'] / $was['qty']) : $was['gross'];
            }
            $priceNote = ! empty($est['tier']['discountPct']) ? 'per piece · '.fmt_qty($est['tier']['discountPct']).'% bulk tier applied' : 'per piece';
            if ($est['nextTier'] && $this->qty > 1) {
                $priceNote .= ' · add '.fmt_qty($est['nextTier']['needed']).' more for '.fmt_qty($est['nextTier']['discountPct']).'% off';
            }
        }

        // ---------- tier table ----------
        $tierRows = $pricing->tierTable($p, array_merge($this->config(), ['sizes' => null]));
        $qtyForTier = $custom ? 0 : $this->qty;

        // ---------- gallery ----------
        // Ready-to-wear with uploaded photos: real photos only (no generated mockup).
        // Custom print, or no photos yet: mockup front/back first, then any photos.
        $gallery = [];
        if (! $p->usesPhotosOnly()) {
            $spec = Mockup::forProduct($p, $this->color);
            $gallery[] = ['type' => 'mock', 'svg' => Mockup::render($spec), 'caption' => $garment ? 'Front · '.Mockup::colorName($this->color) : 'Mockup'];
            if (Mockup::hasBack($spec['kind'])) {
                $gallery[] = ['type' => 'mock', 'svg' => Mockup::render(array_merge($spec, ['view' => 'back', 'graphic' => null])), 'caption' => 'Back · '.Mockup::colorName($this->color)];
            }
        }
        // Uploaded photos follow the selected colour (photos tagged with it + untagged ones), then studio photos.
        $photos = array_merge(
            $p->photosFor($garment ? $this->color : null),
            array_values(array_filter($p->photos ?? [], fn ($ph) => ! str_starts_with($ph, 'products/'))),
        );
        foreach ($photos as $ph) {
            $uploaded = str_starts_with($ph, 'products/');
            $gallery[] = [
                'type' => 'photo',
                'src' => photo_url($ph),
                'caption' => $uploaded ? ($p->photoLabel($ph) ?? 'Product photo') : 'Studio photo — for illustration',
            ];
        }

        // ---------- stock ----------
        $stockKey = $garment && $this->size ? $this->color.'|'.$this->size : null;
        $stockBadge = $p->stockStatus($stockKey, $threshold);
        $stockLine = $custom ? null : $this->stockLine($garment, $threshold);

        $methods = $custom
            ? collect($p->customization['methods'] ?? [])->map(fn ($m) => $rules['printMethods'][$m]['label'] ?? $m)->implode(', ')
            : '';
        $areas = $custom
            ? collect($p->customization['areas'] ?? [])->map(fn ($a) => $rules['printAreas'][$a]['label'] ?? $a)->implode(', ')
            : '';

        return view('livewire.shop.product-detail', [
            'custom' => $custom,
            'garment' => $garment,
            'printMode' => $printMode,
            'priceMain' => $priceMain,
            'priceSuffix' => $priceSuffix ?? null,
            'priceNote' => $priceNote,
            // Discount: crossed-out original price and % off (only when it is really higher).
            'priceWas' => ($off = Product::percentOff($wasAmount ?? null, $nowAmount ?? null)) ? money($wasAmount) : null,
            'priceOff' => $off,
            'tierRows' => $tierRows,
            'qtyForTier' => $qtyForTier,
            'gallery' => $gallery,
            'stockBadge' => $stockBadge,
            'stockLine' => $stockLine,
            'sizeStock' => $garment ? collect($p->sizes ?? [])->mapWithKeys(fn ($s) => [$s => $this->sizeStock($s)])->all() : [],
            'surcharges' => $rules['sizeSurcharges'] ?? [],
            'methods' => $methods,
            'areas' => $areas,
            'screenMin' => $rules['printMethods']['screen']['minQty'] ?? null,
            'customizeHref' => $custom ? Links::customize($p, $this->color) : null,
            'maxQty' => $this->maxQty(),
        ]);
    }

    /* ---------------- helpers ---------------- */

    private function isGarment(): bool
    {
        return $this->product->pricing_model === PricingModel::Garment;
    }

    /** Line config in the shared shape (pricing-engine.js). */
    private function config(): array
    {
        $p = $this->product;
        $c = ['color' => $this->isGarment() ? $this->color : ($p->colors->first()?->code), 'options' => $this->options];
        if ($this->isGarment()) {
            $c['sizes'] = [($this->size ?? ($p->sizes[0] ?? 'M')) => $this->qty];
        } else {
            $c['qty'] = $this->qty;
        }
        if ($p->purchase_type === PurchaseType::Custom && $this->isGarment()) {
            $c['areas'] = ['front'];
            $c['method'] = 'dtf';
        }

        return $c;
    }

    private function sizeStock(string $size): ?int
    {
        if (! $this->color) {
            return null;
        }
        $level = $this->product->inventory->firstWhere('variant_key', $this->color.'|'.$size);

        return $level?->qty;
    }

    private function variantStock(): ?int
    {
        if ($this->isGarment()) {
            return $this->size ? $this->sizeStock($this->size) : null;
        }
        $optId = $this->product->options[0]['id'] ?? null;
        $key = $optId ? ($this->options[$optId] ?? null) : null;

        return $key ? $this->product->inventory->firstWhere('variant_key', $key)?->qty : null;
    }

    private function maxQty(): int
    {
        $n = $this->product->purchase_type === PurchaseType::Standard ? $this->variantStock() : null;

        return $n !== null && $n > 0 ? $n : 999;
    }

    /** @return array{class: string, icon: ?string, text: string, out: bool} */
    private function stockLine(bool $garment, int $threshold): array
    {
        if ($garment && ! $this->size) {
            $avail = collect($this->product->sizes ?? [])->filter(fn ($s) => $this->sizeStock($s) !== 0)->count();

            return $avail
                ? ['class' => 'in', 'icon' => null, 'text' => 'Select a size to see availability.', 'out' => false]
                : ['class' => 'out', 'icon' => 'alert', 'text' => 'Out of stock in '.Mockup::colorName($this->color).' — try another colour.', 'out' => true];
        }

        $n = $this->variantStock();

        return match (true) {
            $n === null => ['class' => 'in', 'icon' => 'check', 'text' => 'Available', 'out' => false],
            $n <= 0 => ['class' => 'out', 'icon' => 'alert', 'text' => 'Out of stock', 'out' => true],
            $n <= $threshold => ['class' => 'low', 'icon' => 'clock', 'text' => 'Low stock — only '.$n.' left', 'out' => false],
            default => ['class' => 'in', 'icon' => 'check', 'text' => 'In stock', 'out' => false],
        };
    }
}
