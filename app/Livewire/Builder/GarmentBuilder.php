<?php

namespace App\Livewire\Builder;

use App\Enums\CatalogStatus;
use App\Livewire\Concerns\TracksMeta;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\SavedDesign;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Pricing\PricingService;
use App\Support\MetaPixel;
use App\Support\Mockup;
use App\Support\PrivateFiles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Custom printing builder for garments (port of pages/customize.js).
 * Only the options that apply to the selected product's customization.mode are shown:
 *   garment    → colour, options, quantity per size, print locations, method, artwork per location
 *   fixed      → size option, quantity, artwork
 * Every price comes from PricingService (the cart re-runs the same rules).
 */
class GarmentBuilder extends Component
{
    use TracksMeta, WithFileUploads;

    public ?int $productId = null;

    public ?string $color = null;

    /** @var array<string, string> */
    public array $options = [];

    /** @var array<string, int|string> */
    public array $sizes = [];

    /** int, but left untyped: number inputs send strings while typing */
    public $qty = 1;

    /** @var list<string> */
    public array $areas = [];

    public ?string $method = null;

    /** area => artwork entry {fileName, fileSize, type, path, preview, scalePct, offsetY} */
    public array $art = [];

    /** area => TemporaryUploadedFile (Livewire upload slots) */
    public array $uploads = [];

    public bool $artworkLater = false;

    public string $notes = '';

    public string $side = 'front';

    public ?string $activeArea = null;

    #[Locked]
    public ?int $editingCartId = null;

    #[Locked]
    public ?int $designId = null;

    public string $designName = '';

    /** Problems shown above the builder */
    public array $problems = [];

    /** "Added to cart" modal summary */
    public ?array $added = null;

    public bool $showSave = false;

    public string $saveName = '';

    public function mount(?int $productId = null, ?string $color = null, ?int $cartItemId = null, ?int $designId = null): void
    {
        $list = $this->products();

        if ($cartItemId && ($item = $this->cartItem($cartItemId)) && $item->product && $list->contains('id', $item->product_id)) {
            $this->loadFromCartItem($item);

            return;
        }

        if ($designId && Auth::check() && ($d = SavedDesign::query()->where('user_id', Auth::id())->find($designId)) && $list->contains('id', $d->product_id)) {
            $this->fill(array_intersect_key($d->state ?? [], array_flip([
                'productId', 'color', 'options', 'sizes', 'qty', 'areas', 'method', 'art', 'artworkLater', 'notes',
            ])));
            $this->designId = $d->id;
            $this->designName = $d->name;
            $this->refreshArtPreviews();
            $this->activeArea = $this->artAreas()[0] ?? null;

            return;
        }

        $p = ($productId ? $list->firstWhere('id', $productId) : null) ?? $list->first();
        $this->startProduct($p, ['color' => $color]);
    }

    /* ======================================================================
     * Data
     * ==================================================================== */

    /** Customisable products that use this builder (print-only services have their own). */
    private ?Collection $productList = null;

    private function products(): Collection
    {
        return $this->productList ??= Product::query()->active()->with('colors', 'inventory', 'category')->orderBy('id')->get()
            ->filter(fn (Product $p) => $p->isCustomizable() && ! in_array($p->customizationMode(), ['transfers', 'meter'], true))
            ->values();
    }

    private ?Product $memo = null;

    private function product(): ?Product
    {
        if (! $this->productId) {
            return null;
        }
        if ($this->memo?->id !== (int) $this->productId) {
            $this->memo = Product::with('colors', 'inventory')->find($this->productId);
        }

        return $this->memo;
    }

    private function cartItem(int $id): ?CartItem
    {
        try {
            return app(CartService::class)->find($id);
        } catch (CartException) {
            return null;
        }
    }

    private function mode(?Product $p = null): string
    {
        return ($p ?? $this->product())?->customizationMode() ?? 'garment';
    }

    /** Areas that take artwork for the current product + state. */
    private function artAreas(?Product $p = null): array
    {
        return match ($this->mode($p)) {
            'garment' => $this->areas,
            default => ['main'],
        };
    }

    public function areaLabel(string $a): string
    {
        $rules = app(PricingService::class)->rules();

        return match ($a) {
            'main' => $this->mode() === 'sheet' ? 'Transfer artwork' : 'Artwork',
            default => ($rules['printAreas'][$a]['label'] ?? $a).' artwork',
        };
    }

    /* ======================================================================
     * State setup (blankState in customize.js)
     * ==================================================================== */

    private function startProduct(Product $p, array $keep = []): void
    {
        $c = $p->customization;
        $codes = $p->colors->pluck('code')->all();

        $this->productId = $p->id;
        $this->color = in_array($keep['color'] ?? null, $codes, true) ? $keep['color'] : ($codes[0] ?? null);
        $this->options = PricingService::defaultOptions($p);
        $this->method = $c['methods'][0] ?? null;
        $this->notes = $keep['notes'] ?? $this->notes;
        $carriedArt = $keep['art'] ?? [];
        $this->art = [];

        if (($c['mode'] ?? null) === 'garment') {
            $areas = array_values(array_intersect($keep['areas'] ?? [], $c['areas']));
            $this->areas = $areas ?: [$c['areas'][0]];
            if (in_array($keep['method'] ?? null, $c['methods'], true)) {
                $this->method = $keep['method'];
            }
            $sizes = array_intersect_key($keep['sizes'] ?? [], array_flip($p->sizes ?? []));
            $this->sizes = $sizes ?: [($p->sizes[min(2, count($p->sizes) - 1)] ?? 'M') => 1];
            foreach ($carriedArt as $a => $f) {
                if (in_array($a, $this->areas, true)) {
                    $this->art[$a] = $f;
                }
            }
        } else {
            $this->areas = [];
            $this->sizes = [];
            $key = $this->artAreas($p)[0];
            $carried = $carriedArt[$key] ?? $carriedArt['main'] ?? $carriedArt['front'] ?? null;
            if ($carried) {
                $this->art[$key] = $carried;
            }
            $this->qty = max(1, (int) ($keep['qty'] ?? 1));
        }

        $this->activeArea = $this->artAreas($p)[0] ?? null;
        $this->side = 'front';
        $this->problems = [];
    }

    private function loadFromCartItem(CartItem $item): void
    {
        $cfg = $item->config ?? [];
        $art = [];
        foreach ($item->artwork ?? [] as $f) {
            $art[$f['area'] ?? 'main'] = $f + ['scalePct' => (int) round(($f['scale'] ?? 0.9) * 100), 'offsetY' => (int) ($f['offsetY'] ?? 0)];
        }
        $this->startProduct($item->product, [
            'color' => $cfg['color'] ?? null, 'sizes' => $cfg['sizes'] ?? [], 'areas' => $cfg['areas'] ?? [],
            'method' => $cfg['method'] ?? null, 'art' => $art, 'notes' => $item->notes ?? '', 'qty' => $item->qty,
        ]);
        $this->options = ($cfg['options'] ?? []) ?: $this->options;
        $this->artworkLater = (bool) $item->artwork_later;
        $this->editingCartId = $item->id;
        $this->refreshArtPreviews();
    }

    /** Re-sign preview URLs (e.g. after APP_KEY rotation or for saved designs). */
    private function refreshArtPreviews(): void
    {
        foreach ($this->art as $a => $f) {
            if (! empty($f['path'])) {
                $this->art[$a]['preview'] = PrivateFiles::previewUrl($f['path']);
            }
        }
    }

    /* ======================================================================
     * Reactions to input
     * ==================================================================== */

    public function updatedProductId($id): void
    {
        $p = $this->products()->firstWhere('id', (int) $id);
        if (! $p) {
            return;
        }
        $this->startProduct($p, [
            'color' => $this->color, 'sizes' => $this->sizes, 'areas' => $this->areas, 'method' => $this->method,
            'art' => $this->art, 'notes' => $this->notes, 'qty' => PricingService::totalQty($this->config()) ?: 1,
        ]);
    }

    public function updatedAreas(): void
    {
        $p = $this->product();
        $order = $p->customization['areas'] ?? [];
        $this->areas = array_values(array_filter($order, fn ($a) => in_array($a, $this->areas, true)));
        $this->art = array_intersect_key($this->art, array_flip($this->areas));
        if (! in_array($this->activeArea, $this->areas, true)) {
            $this->activeArea = end($this->areas) ?: null;
        }
        if ($this->activeArea) {
            $this->side = $this->viewFor($this->activeArea);
        }
    }

    public function updatedSizes(): void
    {
        foreach ($this->sizes as $s => $q) {
            $this->sizes[$s] = max(0, min(5000, (int) $q));
        }
    }

    public function updatedQty(): void
    {
        $this->qty = max(1, min(10000, (int) $this->qty));
    }

    public function step(int $delta): void
    {
        $this->qty = max(1, min(10000, (int) $this->qty + $delta));
    }

    /** A file was chosen for an area (wire:model="uploads.{area}"). */
    public function updatedUploads($value, string $area): void
    {
        $this->validateOnly('uploads.'.$area, ['uploads.'.$area => PrivateFiles::rules()], PrivateFiles::messages('uploads.'.$area));
        if (! in_array($area, $this->artAreas(), true)) {
            unset($this->uploads[$area]);

            return;
        }
        $meta = PrivateFiles::store($this->uploads[$area]);
        unset($this->uploads[$area]);

        $small = $this->mode() === 'garment' && (str_contains($area, 'sleeve') || $area === 'left-chest');
        $this->art[$area] = $meta + ['scalePct' => $small ? 100 : 90, 'offsetY' => 0];
        $this->activeArea = $area;
        $this->side = $this->viewFor($area);
        $this->dispatch('toast', message: '“'.$meta['fileName'].'” added to '.mb_strtolower($this->areaLabel($area)).'.', type: 'success');
    }

    public function removeArt(string $area): void
    {
        unset($this->art[$area]);
    }

    public function showArea(string $area): void
    {
        $this->activeArea = $area;
        $this->side = $this->viewFor($area);
    }

    public function setView(string $view): void
    {
        $this->side = $view === 'back' ? 'back' : 'front';
    }

    private function viewFor(string $area): string
    {
        $kind = $this->product()?->customization['mockup'] ?? 'tee';

        return in_array($area, Mockup::areasFor($kind, 'back'), true) ? 'back' : 'front';
    }

    /* ======================================================================
     * Config + payloads
     * ==================================================================== */

    private function config(?Product $p = null): array
    {
        $p ??= $this->product();
        $mode = $this->mode($p);
        $c = ['color' => $p && $p->colors->isNotEmpty() ? $this->color : null, 'options' => $this->options];

        if ($mode === 'garment') {
            $c['sizes'] = array_filter(array_map('intval', $this->sizes), fn ($q) => $q > 0);
            $c['areas'] = $this->areas;
            $c['method'] = $this->method;
        } else {
            $c['qty'] = (int) $this->qty;
        }

        return $c;
    }

    private function artList(): array
    {
        $out = [];
        foreach ($this->artAreas() as $a) {
            if ($f = $this->art[$a] ?? null) {
                $out[] = [
                    'area' => $a, 'fileName' => $f['fileName'], 'fileSize' => $f['fileSize'] ?? null, 'type' => $f['type'] ?? null,
                    'path' => $f['path'] ?? null, 'preview' => $f['preview'] ?? null,
                    'scale' => ($f['scalePct'] ?? 90) / 100, 'offsetY' => (int) ($f['offsetY'] ?? 0),
                ];
            }
        }

        return $out;
    }

    private function payload(): array
    {
        return [
            'config' => $this->config(),
            'artwork' => $this->artList(),
            'artworkLater' => $this->artworkLater,
            'notes' => $this->notes,
            'savedDesignId' => $this->designId,
        ];
    }

    /** @return list<string> */
    private function validationProblems(array $est): array
    {
        $errors = $est['errors'];
        $missing = array_values(array_filter($this->artAreas(), fn ($a) => empty($this->art[$a])));
        if ($missing && ! $this->artworkLater) {
            $errors[] = 'Add artwork for '.implode(', ', array_map(fn ($a) => str_replace(' artwork', '', $this->areaLabel($a)), $missing)).' — or tick “I’ll send artwork later”.';
        }

        return $errors;
    }

    /* ======================================================================
     * Actions
     * ==================================================================== */

    public function addToCart(CartService $cart): void
    {
        $this->problems = [];
        $p = $this->product();
        $est = app(PricingService::class)->estimate($p, $this->config($p));
        if ($problems = $this->validationProblems($est)) {
            $this->problems = $problems;
            $this->dispatch('builder-problems');

            return;
        }

        try {
            if ($this->editingCartId && ($item = $this->cartItem($this->editingCartId))) {
                $cart->replace($item, $this->payload());
                session()->flash('toast', ['message' => 'Cart item updated.', 'type' => 'success']);
                $this->redirectRoute('cart', navigate: false);

                return;
            }
            $item = $cart->add($p, $this->payload());
        } catch (CartException $e) {
            $this->problems = [$e->getMessage()];
            $this->dispatch('builder-problems');

            return;
        }

        $this->trackMeta('AddToCart', MetaPixel::productData($p, (float) $item->line_total, (float) $item->qty));
        $this->dispatch('cart-updated', count: $cart->count());
        $this->added = [
            'name' => $p->name,
            'qty' => (float) $item->qty,
            'total' => (float) $item->line_total,
            'requiresQuote' => (bool) $item->requires_quote,
            'mockup' => $this->mockupSpec($p),
        ];
    }

    public function designAnother(): void
    {
        $this->added = null;
        $p = $this->product();
        $this->art = [];
        $this->notes = '';
        $this->startProduct($p, ['color' => $this->color]);
        $this->designId = null;
        $this->designName = '';
    }

    public function closeAdded(): void
    {
        $this->added = null;
    }

    public function openSave(): void
    {
        if (! Auth::check()) {
            session()->put('url.intended', route('customize', ['path' => 'garment', 'product' => $this->product()?->slug]));
            $this->dispatch('toast', message: 'Sign in to save designs to your account.', type: 'info', action: ['label' => 'Sign in', 'href' => route('login')]);

            return;
        }
        $p = $this->product();
        $this->saveName = $this->designName ?: $p->name.($this->color ? ' — '.Mockup::colorName($this->color) : '').' ('.now()->format('j M Y').')';
        $this->showSave = true;
    }

    public function saveDesign(): void
    {
        $this->validate(['saveName' => ['required', 'string', 'max:80']], [], ['saveName' => 'design name']);
        $design = $this->persistDesign($this->saveName);
        // Saved designs are this shop's wishlist → Meta AddToWishlist.
        $p = $this->product();
        $est = app(PricingService::class)->estimate($p, $this->config($p));
        $this->trackMeta('AddToWishlist', MetaPixel::productData($p, (float) ($est['total'] ?? 0), (float) ($est['qty'] ?? 1)));
        $this->showSave = false;
        $this->dispatch('toast', message: 'Design saved.', type: 'success', action: ['label' => 'View saved designs', 'href' => route('account.designs')]);
        $this->designName = $design->name;
    }

    /** "Request a quote" → bulk order form, prefilled from this design. */
    public function requestQuote()
    {
        if (! Auth::check()) {
            return $this->redirectRoute('bulk-order', ['product' => $this->product()?->slug], navigate: false);
        }
        $design = $this->persistDesign($this->designName ?: $this->product()->name.' — quote request');

        return $this->redirectRoute('bulk-order', ['design' => $design->id], navigate: false);
    }

    private function persistDesign(string $name): SavedDesign
    {
        $p = $this->product();
        $state = [
            'productId' => $this->productId, 'color' => $this->color, 'options' => $this->options, 'sizes' => $this->sizes,
            'qty' => $this->qty, 'areas' => $this->areas, 'method' => $this->method,
            'art' => $this->art, 'artworkLater' => $this->artworkLater, 'notes' => $this->notes,
            'config' => $this->config($p), 'mockup' => $this->mockupSpec($p),
        ];
        $design = $this->designId
            ? SavedDesign::query()->where('user_id', Auth::id())->find($this->designId)
            : null;
        $design ??= new SavedDesign(['user_id' => Auth::id()]);
        $design->fill(['product_id' => $p->id, 'name' => trim($name), 'state' => $state])->save();
        $this->designId = $design->id;

        return $design;
    }

    /* ======================================================================
     * Render
     * ==================================================================== */

    private function mockupSpec(Product $p): array
    {
        $kind = $p->customization['mockup'] ?? 'tee';
        $artMap = [];
        foreach ($this->artAreas($p) as $a) {
            $f = $this->art[$a] ?? null;
            if ($f && ! empty($f['preview'])) {
                $artMap[$a] = ['src' => $f['preview'], 'scale' => ($f['scalePct'] ?? 90) / 100, 'offsetY' => (int) ($f['offsetY'] ?? 0)];
            }
        }
        $viewAreas = array_values(array_filter($this->artAreas($p), fn ($a) => $a === 'main' || $this->viewFor($a) === $this->side));

        return [
            'kind' => $kind,
            'color' => $this->color ?: ($p->colors->first()?->code ?? 'white'),
            'view' => $this->side,
            'art' => $artMap,
            'areas' => $viewAreas,
            'activeArea' => $this->activeArea,
            'label' => $p->name.' preview, '.$this->side.' view',
        ];
    }

    public function render()
    {
        $p = $this->product();
        $pricing = app(PricingService::class);
        $rules = $pricing->rules();
        $config = $this->config($p);
        $est = $pricing->estimate($p, $config);
        $artAreas = $this->artAreas($p);
        $missing = array_values(array_filter($artAreas, fn ($a) => empty($this->art[$a])));
        $spec = $this->mockupSpec($p);
        $threshold = (int) setting('store.lowStockThreshold', 5);

        $sizeHints = [];
        foreach ($p->sizes ?? [] as $s) {
            $blank = $p->inventory->firstWhere('variant_key', $this->color.'|'.$s)?->qty;
            $sizeHints[$s] = $blank === 0 ? 'Restock needed' : ($blank !== null && $blank <= $threshold ? 'Low blank stock' : '');
        }

        return view('livewire.builder.garment-builder', [
            'product' => $p,
            'products' => $this->products(),
            'mode' => $this->mode($p),
            'rules' => $rules,
            'est' => $est,
            'config' => $config,
            'artAreas' => $artAreas,
            'missing' => $missing,
            'stage' => Mockup::render($spec),
            'stageKind' => $spec['kind'],
            'hasArt' => ! empty($spec['art']),
            'hasBack' => Mockup::hasBack($spec['kind']),
            'sizeHints' => $sizeHints,
            'methodRule' => $rules['printMethods'][$this->method] ?? null, // not "method": that name is the public property (code string)
            'fromPrices' => $this->products()->mapWithKeys(fn ($x) => [$x->id => $pricing->fromPrice($x)]),
        ]);
    }
}
