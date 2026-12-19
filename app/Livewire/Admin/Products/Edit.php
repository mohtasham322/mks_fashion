<?php

namespace App\Livewire\Admin\Products;

use App\Enums\CatalogStatus;
use App\Enums\Permission;
use App\Enums\PricingModel;
use App\Enums\PurchaseType;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Product editor (admin/product-edit.js): general, variants & options, images, inventory, pricing, customisation.
 * Saves to products + color_product + inventory_levels, so the storefront uses the new values immediately.
 */
class Edit extends Component
{
    use AdminComponent, WithFileUploads;

    public const TABS = ['general' => 'General', 'variants' => 'Variants & options', 'images' => 'Images', 'inventory' => 'Inventory', 'pricing' => 'Pricing', 'custom' => 'Customisation'];

    public const ALL_SIZES = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y', '12-13Y'];

    public const STUDIO_PHOTOS = ['dtf-heat-press.jpg', 'studio-rack-tees.jpg', 'dtf-printer-studio.jpg', 'ready-design-tees.jpg', 'folded-brand-tees.jpg'];

    public const MODES = [
        'garment' => 'Garment — sizes, locations, method',
        'transfers' => 'Print only — transfers / stickers by piece (Print services)',
        'meter' => 'Print only — by the linear metre (Print services)',
        'sheet' => 'Transfer sheet — size/length + qty',
        'fixed' => 'Fixed item — option + qty',
    ];

    public const MOCKUPS = ['tee', 'hoodie', 'sweatshirt', 'polo', 'sheet'];

    #[Locked]
    public ?int $productId = null;

    #[Url(except: 'general')]
    public string $tab = 'general';

    /** Editable product state (mirrors the products row). */
    public array $p = [];

    /** variant_key => qty ('' = not tracked) */
    public array $inv = [];

    public string $newSize = '';

    public const MAX_PHOTOS = 12;

    public const MAX_COLORS = 30;

    /** "Add colour" form (Variants tab). */
    public bool $addingColor = false;

    public array $newColor = ['name' => '', 'hex' => '#1f3a5f'];

    /** Bulk stock box (Inventory tab): quantity + scope ("all", "color:<code>", "size:<size>"). */
    public string $bulkQty = '';

    public string $bulkScope = 'all';

    /** Suggestions for the per-photo angle field (free text is allowed). */
    public const PHOTO_ANGLES = ['Front', 'Back', 'Side', 'Detail', 'Close-up', 'On model', 'Flat lay', 'Label / tag'];

    /** Images picked in this session, stored on save. */
    public array $pending = [];

    /** Angle label per pending upload (same index as $pending). */
    public array $pendingLabels = [];

    /** Angle label per saved photo: path => label. */
    public array $photoLabels = [];

    /** Colour per saved photo: labelKey(path) => colour code ('' = all colours). */
    public array $photoColors = [];

    /** Colour per pending upload (same index as $pending). */
    public array $pendingColors = [];

    public $newUploads = [];

    public bool $dirty = false;

    protected function permission(): ?Permission
    {
        return Permission::Products;
    }

    public function mount(?Product $product = null): void
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'general';
        }
        if ($product?->exists) {
            $product->load(['colors', 'inventory']);
            $this->productId = $product->id;
            $this->p = [
                'name' => $product->name, 'slug' => $product->slug, 'category_id' => $product->category_id,
                'status' => $product->status->value, 'availability' => (string) $product->availability,
                'purchase_type' => $product->purchase_type->value, 'pricing_model' => $product->pricing_model->value,
                'base_price' => (float) ($product->onSale() ? $product->compare_at_price : $product->base_price), 'sale_price' => $product->onSale() ? (string) (float) $product->base_price : '', 'tier_set' => (string) $product->tier_set,
                'featured' => (bool) $product->featured, 'summary' => (string) $product->summary,
                'description' => (string) $product->description, 'badges' => implode(', ', $product->badges ?? []),
                'limits' => ['min' => (int) ($product->limits['min'] ?? 1), 'bulkFrom' => (int) ($product->limits['bulkFrom'] ?? 12)],
                'colors' => $product->colors->pluck('code')->all(),
                'sizes' => $product->sizes ?? [],
                'options' => $product->options ?? [],
                'specs' => $product->specs ?? [],
                'photos' => $product->photos ?? [],
                'customization' => $product->customization,
            ];
            $this->inv = $product->inventory->mapWithKeys(fn ($l) => [$l->variant_key => (string) $l->qty])->all();
            $this->photoLabels = self::labelsForForm($product->photo_labels);
            $this->photoColors = self::labelsForForm($product->photo_colors);
            // Photos without a colour yet: pre-fill it when the angle label or file name names a colour
            // (e.g. "Black front"). Only saved when staff save the product.
            foreach ($this->savedUploads() as $path) {
                $k = self::labelKey($path);
                if (($this->photoColors[$k] ?? '') === '') {
                    $this->photoColors[$k] = $this->guessColor(($this->photoLabels[$k] ?? '').' '.basename($path)) ?? '';
                }
            }
        } else {
            $this->p = [
                'name' => '', 'slug' => '', 'category_id' => Category::ordered()->value('id'), 'status' => 'draft', 'availability' => '',
                'purchase_type' => 'custom', 'pricing_model' => 'garment', 'base_price' => 0, 'sale_price' => '', 'tier_set' => 'apparel', 'featured' => false,
                'summary' => '', 'description' => '', 'badges' => '', 'limits' => ['min' => 1, 'bulkFrom' => 12],
                'colors' => [], 'sizes' => ['S', 'M', 'L', 'XL'], 'options' => [], 'specs' => [], 'photos' => [],
                'customization' => ['mode' => 'garment', 'mockup' => 'tee', 'areas' => ['front', 'back'], 'methods' => ['dtf']],
            ];
        }
    }

    /* ---------------- interactions ---------------- */

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, self::TABS)) {
            $this->tab = $tab;
        }
    }

    public function updated($name): void
    {
        // Helper inputs (new size/colour form, bulk stock box) don't change the product until applied.
        $helpers = ['tab', 'newSize', 'newUploads', 'addingColor', 'bulkQty', 'bulkScope'];
        if (! in_array($name, $helpers, true) && ! str_starts_with($name, 'newColor')) {
            $this->dirty = true;
        }
    }

    /* ---------------- colours ---------------- */

    public function startAddColor(): void
    {
        $this->resetErrorBag(['newColor.name', 'newColor.hex']);
        $this->newColor['name'] = '';
        $this->addingColor = true;
    }

    public function cancelAddColor(): void
    {
        $this->resetErrorBag(['newColor.name', 'newColor.hex']);
        $this->addingColor = false;
    }

    /** "Add colour": name + colour picker. Saved to the shared colours table (variant keys use its code). */
    public function addColor(): void
    {
        $this->resetErrorBag(['newColor.name', 'newColor.hex']);
        $name = trim(preg_replace('/\s+/', ' ', (string) ($this->newColor['name'] ?? '')));
        $hex = strtolower(trim((string) ($this->newColor['hex'] ?? '')));

        if ($name === '' || mb_strlen($name) > 40) {
            $this->addError('newColor.name', 'Enter a colour name (up to 40 characters), e.g. Navy.');

            return;
        }
        if (! preg_match('/^#[0-9a-f]{6}$/', $hex)) {
            $this->addError('newColor.hex', 'Pick a colour.');

            return;
        }
        if (count($this->p['colors'] ?? []) >= self::MAX_COLORS) {
            $this->addError('newColor.name', 'A product can have up to '.self::MAX_COLORS.' colours.');

            return;
        }

        $color = self::findOrCreateColor($name, $hex);
        if (in_array($color->code, $this->p['colors'] ?? [], true)) {
            $this->addError('newColor.name', '“'.$color->name.'” is already added.');

            return;
        }

        $this->p['colors'][] = $color->code;
        $this->newColor['name'] = '';
        $this->addingColor = false;
        $this->dirty = true;
    }

    public function removeColor(string $code): void
    {
        $this->p['colors'] = array_values(array_filter($this->p['colors'] ?? [], fn ($c) => $c !== $code));
        $this->dirty = true;
    }

    /** The first colour is the main one (mockups, default selection on the storefront). */
    public function makeMainColor(string $code): void
    {
        if (in_array($code, $this->p['colors'] ?? [], true)) {
            $this->p['colors'] = array_values(array_merge([$code], array_diff($this->p['colors'], [$code])));
            $this->dirty = true;
        }
    }

    /** Reuse an identical colour (same name and shade); otherwise create one with a unique code. */
    private static function findOrCreateColor(string $name, string $hex): Color
    {
        $existing = Color::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->whereRaw('LOWER(hex) = ?', [$hex])
            ->first();
        if ($existing) {
            return $existing;
        }

        $base = Str::limit(Str::slug($name) ?: 'colour', 40, '');
        $code = $base;
        for ($n = 2; Color::where('code', $code)->exists(); $n++) {
            $code = $base.'-'.$n;
        }

        return Color::create(['code' => $code, 'name' => $name, 'hex' => $hex, 'sort' => (int) Color::max('sort') + 1]);
    }

    /* ---------------- stock ---------------- */

    /** "Set stock to N for all / one colour / one size". Empty = clear (not tracked). */
    public function applyStock(): void
    {
        $this->resetErrorBag('bulkQty');
        $v = trim((string) $this->bulkQty);
        if ($v !== '' && (! ctype_digit($v) || (int) $v > 1000000)) {
            $this->addError('bulkQty', 'Enter a whole number, 0 or more — or leave it empty to clear.');

            return;
        }

        $scope = (string) $this->bulkScope;
        $n = 0;
        foreach (array_keys($this->variantRows()) as $key) {
            [$c, $s] = array_pad(explode('|', (string) $key, 2), 2, null);
            $match = match (true) {
                $scope === 'all' => true,
                str_starts_with($scope, 'color:') => $c === substr($scope, 6) && $s !== null,
                str_starts_with($scope, 'size:') => $s === substr($scope, 5),
                default => false,
            };
            if ($match) {
                $this->inv[$key] = $v === '' ? '' : (string) (int) $v;
                $n++;
            }
        }

        if (! $n) {
            $this->addError('bulkQty', 'Nothing to update — check the colours and sizes in the Variants tab.');

            return;
        }
        $this->dirty = true;
        $this->toast($v === '' ? 'Stock cleared for '.$n.' variant'.($n === 1 ? '' : 's').'.' : 'Stock set to '.(int) $v.' for '.$n.' variant'.($n === 1 ? '' : 's').'. Save to apply.');
    }

    public function updatedP($value, $key): void
    {
        if ($key === 'purchase_type') {
            if ($value === PurchaseType::Custom->value && empty($this->p['customization'])) {
                $this->p['customization'] = ['mode' => $this->p['pricing_model'] === 'garment' ? 'garment' : 'fixed', 'mockup' => 'tee', 'areas' => ['front'], 'methods' => ['dtf']];
            }
            if ($value === PurchaseType::Standard->value) {
                $this->p['customization'] = null;
            }
        }
        if (str_starts_with($key, 'sizes')) {
            $this->p['sizes'] = self::sortSizes($this->p['sizes'] ?? []);
        }
    }

    public static function sortSizes(array $sizes): array
    {
        $sizes = array_values(array_unique(array_filter($sizes, fn ($s) => $s !== '' && $s !== null)));
        usort($sizes, function ($a, $b) {
            $ia = array_search($a, self::ALL_SIZES, true);
            $ib = array_search($b, self::ALL_SIZES, true);

            return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib);
        });

        return $sizes;
    }

    public function addSize(): void
    {
        $v = Str::upper(trim($this->newSize));
        if ($v !== '' && mb_strlen($v) <= 12 && ! in_array($v, $this->p['sizes'], true)) {
            $this->p['sizes'] = self::sortSizes([...$this->p['sizes'], $v]);
            $this->dirty = true;
        }
        $this->newSize = '';
    }

    public function addOption(): void
    {
        $this->p['options'][] = ['id' => 'opt'.(count($this->p['options']) + 1).Str::lower(Str::random(3)), 'label' => 'New option', 'values' => [['id' => '', 'label' => 'Value 1', 'priceDelta' => 0]]];
        $this->dirty = true;
    }

    public function removeOption(int $i): void
    {
        unset($this->p['options'][$i]);
        $this->p['options'] = array_values($this->p['options']);
        $this->dirty = true;
    }

    public function addValue(int $i): void
    {
        $this->p['options'][$i]['values'][] = ['id' => '', 'label' => 'New value', 'priceDelta' => 0];
        $this->dirty = true;
    }

    public function removeValue(int $i, int $j): void
    {
        if (count($this->p['options'][$i]['values'] ?? []) <= 1) {
            $this->toast('An option needs at least one value.', 'error');

            return;
        }
        unset($this->p['options'][$i]['values'][$j]);
        $this->p['options'][$i]['values'] = array_values($this->p['options'][$i]['values']);
        $this->dirty = true;
    }

    public function addSpec(): void
    {
        $this->p['specs'][] = ['', ''];
        $this->dirty = true;
    }

    public function removeSpec(int $i): void
    {
        unset($this->p['specs'][$i]);
        $this->p['specs'] = array_values($this->p['specs']);
        $this->dirty = true;
    }

    public function updatedNewUploads(): void
    {
        $this->newUploads = array_values(array_filter((array) $this->newUploads));
        $this->validate(['newUploads.*' => ['image', 'max:5120', 'extensions:jpg,jpeg,png,webp']], [
            'newUploads.*.image' => 'Product images must be JPG, PNG or WEBP.',
            'newUploads.*.extensions' => 'Product images must be JPG, PNG or WEBP.',
            'newUploads.*.max' => 'Product images must be 5 MB or smaller.',
        ]);

        $room = self::MAX_PHOTOS - count($this->savedUploads()) - count($this->pending);
        if ($room <= 0) {
            $this->newUploads = [];
            $this->addError('newUploads.0', 'A product can have up to '.self::MAX_PHOTOS.' uploaded images. Remove one to add another.');

            return;
        }
        if (count($this->newUploads) > $room) {
            $this->addError('newUploads.0', 'Only the first '.$room.' image'.($room === 1 ? '' : 's').' were added — a product can have up to '.self::MAX_PHOTOS.'.');
        }

        // Suggest an angle for each new image in order (Front, Back, Side…) — staff can change it.
        $used = array_map('strtolower', array_filter(array_merge(array_values($this->photoLabels), $this->pendingLabels), fn ($l) => is_string($l) && $l !== ''));
        $suggest = array_values(array_filter(self::PHOTO_ANGLES, fn ($a) => ! in_array(strtolower($a), $used, true)));

        foreach (array_slice($this->newUploads, 0, $room) as $n => $file) {
            $this->pending[] = $file;
            $this->pendingLabels[] = $suggest[$n] ?? '';
            // e.g. "navy-back.jpg" → Navy
            $this->pendingColors[] = $this->guessColor(pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME)) ?? '';
        }
        $this->newUploads = [];
        $this->dirty = true;
    }

    public function removePending(int $i): void
    {
        unset($this->pending[$i], $this->pendingLabels[$i], $this->pendingColors[$i]);
        $this->pending = array_values($this->pending);
        $this->pendingLabels = array_values($this->pendingLabels);
        $this->pendingColors = array_values($this->pendingColors);
    }

    public function removePhoto(string $path): void
    {
        $this->p['photos'] = array_values(array_filter($this->p['photos'], fn ($x) => $x !== $path));
        unset($this->photoLabels[self::labelKey($path)], $this->photoColors[self::labelKey($path)]);
        $this->dirty = true;
    }

    /** Move a saved upload earlier (-1) or later (+1); the first uploaded photo is the main image. */
    public function movePhoto(string $path, int $dir): void
    {
        $uploads = $this->savedUploads();
        $i = array_search($path, $uploads, true);
        $j = $i === false ? false : $i + ($dir < 0 ? -1 : 1);
        if ($i === false || $j < 0 || $j >= count($uploads)) {
            return;
        }
        [$uploads[$i], $uploads[$j]] = [$uploads[$j], $uploads[$i]];
        $this->p['photos'] = array_merge($uploads, $this->studioPhotos());
        $this->dirty = true;
    }

    public function makeMainPhoto(string $path): void
    {
        $uploads = $this->savedUploads();
        if (! in_array($path, $uploads, true)) {
            return;
        }
        $this->p['photos'] = array_merge([$path], array_values(array_diff($uploads, [$path])), $this->studioPhotos());
        $this->dirty = true;
    }

    /** @return list<string> saved uploads ("products/…") in order */
    private function savedUploads(): array
    {
        return array_values(array_filter($this->p['photos'] ?? [], fn ($x) => str_starts_with($x, 'products/')));
    }

    /**
     * Form "Price" + optional "Discounted price" → columns. With a discount, customers pay the discounted
     * price (base_price, used by pricing/cart/orders) and the price is kept as compare_at_price (crossed out).
     */
    private static function priceFields(array $d): array
    {
        $price = (float) ($d['base_price'] ?: 0);
        $sale = $d['sale_price'] ?? '';
        if ($sale !== '' && $sale !== null && is_numeric($sale) && (float) $sale < $price) {
            return ['base_price' => (float) $sale, 'compare_at_price' => $price];
        }

        return ['base_price' => $price, 'compare_at_price' => null];
    }

    /** Form key for a photo's label — paths contain "." and "/", which wire:model would treat as nesting. */
    public static function labelKey(string $path): string
    {
        return 'k'.md5($path);
    }

    /**
     * The product colour named in a photo's label or file name ("Navy back", "black-front_2"), or null.
     * Longer names win, so "Navy Blue" beats "Blue".
     */
    private function guessColor(string $text): ?string
    {
        $text = ' '.mb_strtolower(preg_replace('/[^\pL\pN]+/u', ' ', $text)).' ';
        if (trim($text) === '' || empty($this->p['colors'])) {
            return null;
        }
        $candidates = Color::whereIn('code', $this->p['colors'])->get(['code', 'name'])
            ->sortByDesc(fn ($c) => mb_strlen($c->name));
        foreach ($candidates as $c) {
            foreach (array_unique([$c->name, str_replace('-', ' ', $c->code)]) as $needle) {
                $needle = trim(mb_strtolower(preg_replace('/[^\pL\pN]+/u', ' ', $needle)));
                if ($needle !== '' && str_contains($text, ' '.$needle.' ')) {
                    return $c->code;
                }
            }
        }

        return null;
    }

    /** DB {path: label} → form {labelKey: label}. */
    private static function labelsForForm(?array $labels): array
    {
        $out = [];
        foreach ($labels ?? [] as $path => $label) {
            $out[self::labelKey((string) $path)] = (string) $label;
        }

        return $out;
    }

    /**
     * Ready-to-buy products are shown with their main image instead of the mockup (as on the storefront):
     * the first saved upload, or — before the first save — the first image just picked.
     */
    private function previewPhoto(): ?string
    {
        if (($this->p['purchase_type'] ?? null) !== PurchaseType::Standard->value) {
            return null;
        }
        if ($first = $this->savedUploads()[0] ?? null) {
            return photo_url($first);
        }
        foreach ($this->pending as $file) {
            if (method_exists($file, 'isPreviewable') && $file->isPreviewable()) {
                return \App\Http\Controllers\UploadPreviewController::url($file);
            }
        }

        return null;
    }

    /** @return list<string> ticked stock studio photos */
    private function studioPhotos(): array
    {
        return array_values(array_filter($this->p['photos'] ?? [], fn ($x) => ! str_starts_with($x, 'products/')));
    }

    /* ---------------- save ---------------- */

    private function editorRules(): array
    {
        $garment = ($this->p['pricing_model'] ?? null) === PricingModel::Garment->value;
        $custom = ($this->p['purchase_type'] ?? null) === PurchaseType::Custom->value;
        $tierSets = array_keys(app(PricingService::class)->rules()['tierSets'] ?? []);

        return [
            'p.name' => ['required', 'string', 'max:150'],
            'p.slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'p.category_id' => ['required', 'integer', 'exists:categories,id'],
            'p.status' => ['required', Rule::enum(CatalogStatus::class)],
            'p.availability' => ['nullable', 'in:made_to_order,quote_only'],
            'p.purchase_type' => ['required', Rule::enum(PurchaseType::class)],
            'p.pricing_model' => ['required', Rule::enum(PricingModel::class)],
            'p.base_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            // Optional discount: must be below the price; saved as base_price with the price kept as compare_at_price.
            'p.sale_price' => ['nullable', 'numeric', 'min:0', 'lt:p.base_price'],
            'p.tier_set' => ['nullable', Rule::in($tierSets)],
            'p.summary' => ['nullable', 'string', 'max:500'],
            'p.description' => ['nullable', 'string', 'max:10000'],
            'p.badges' => ['nullable', 'string', 'max:300'],
            'p.limits.min' => ['required', 'integer', 'min:1', 'max:100000'],
            'p.limits.bulkFrom' => ['required', 'integer', 'min:1', 'max:100000'],
            'p.colors' => [$garment ? 'required' : 'nullable', 'array', $garment ? 'min:1' : 'min:0'],
            'p.colors.*' => ['string', 'exists:colors,code'],
            'p.sizes' => [$garment ? 'required' : 'nullable', 'array', $garment ? 'min:1' : 'min:0'],
            'p.sizes.*' => ['string', 'max:12'],
            'p.options' => ['array'],
            'p.options.*.label' => ['required', 'string', 'max:60'],
            'p.options.*.values' => ['required', 'array', 'min:1'],
            'p.options.*.values.*.label' => ['required', 'string', 'max:80'],
            'p.options.*.values.*.priceDelta' => ['nullable', 'numeric', 'min:-9999999', 'max:9999999'],
            'p.specs.*.0' => ['required', 'string', 'max:80'],
            'p.specs.*.1' => ['required', 'string', 'max:300'],
            'p.customization' => [$custom ? 'required' : 'nullable', 'array'],
            'p.customization.mode' => [$custom ? 'required' : 'nullable', Rule::in(array_keys(self::MODES))],
            'p.customization.mockup' => [$custom ? 'required' : 'nullable', Rule::in(self::MOCKUPS)],
            'p.customization.areas' => [$custom && ($this->p['customization']['mode'] ?? null) === 'garment' ? 'required' : 'nullable', 'array'],
            'p.customization.methods' => [$custom ? 'required' : 'nullable', 'array'],
            'inv.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'pending.*' => ['image', 'max:5120'],
        ];
    }

    private function editorMessages(): array
    {
        return [
            'p.name.required' => 'Product name is required.',
            'p.slug.regex' => 'Use lowercase letters, numbers and dashes in the URL slug.',
            'p.base_price.*' => 'Price must be 0 or more.',
            'p.sale_price.lt' => 'The discounted price must be lower than the price.',
            'p.sale_price.*' => 'Discounted price must be a number, 0 or more — or leave it empty for no discount.',
            'p.colors.required' => 'Add at least one colour.',
            'p.colors.min' => 'Add at least one colour.',
            'p.sizes.required' => 'Choose at least one size.',
            'p.sizes.min' => 'Choose at least one size.',
            'p.limits.min.*' => 'Minimum order must be at least 1.',
            'p.limits.bulkFrom.*' => 'Bulk pricing must start at 1 or more.',
            'p.options.*.label.required' => 'Every option needs a name.',
            'p.options.*.values.*.label.required' => 'Every option value needs a label.',
            'p.specs.*.*.required' => 'Fill in or remove empty specification rows.',
            'p.customization.areas.required' => 'Choose at least one print location.',
            'p.customization.methods.required' => 'Choose at least one printing method.',
            'inv.*.*' => 'Stock must be a whole number, 0 or more.',
        ];
    }

    private static function tabFor(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'p.colors'), str_starts_with($key, 'p.sizes'), str_starts_with($key, 'p.options'), $key === 'p.pricing_model' => 'variants',
            str_starts_with($key, 'p.base_price'), str_starts_with($key, 'p.sale_price'), str_starts_with($key, 'p.tier_set'), str_starts_with($key, 'p.specs') => 'pricing',
            str_starts_with($key, 'p.customization') => 'custom',
            str_starts_with($key, 'inv') => 'inventory',
            str_starts_with($key, 'pending') => 'images',
            default => 'general',
        };
    }

    public function save()
    {
        try {
            $this->validate($this->editorRules(), $this->editorMessages());
        } catch (ValidationException $e) {
            $this->tab = self::tabFor(array_key_first($e->errors()));
            throw $e;
        }

        $d = $this->p;
        $custom = $d['purchase_type'] === PurchaseType::Custom->value;

        // Stable ids for options / values (inventory rows and saved carts reference them).
        $options = [];
        foreach ($d['options'] as $o) {
            $vals = [];
            $used = [];
            foreach ($o['values'] as $v) {
                $id = trim((string) ($v['id'] ?? '')) ?: (Str::slug($v['label']) ?: 'v');
                $base = $id;
                $n = 2;
                while (in_array($id, $used, true)) {
                    $id = $base.'-'.$n++;
                }
                $used[] = $id;
                $vals[] = ['id' => $id, 'label' => trim($v['label']), 'priceDelta' => (float) ($v['priceDelta'] ?? 0)];
            }
            $options[] = ['id' => $o['id'] ?: Str::slug($o['label']), 'label' => trim($o['label']), 'values' => $vals];
        }

        $customization = $custom ? [
            'mode' => $d['customization']['mode'],
            'mockup' => $d['customization']['mockup'],
            'areas' => array_values($d['customization']['areas'] ?? []),
            'methods' => array_values($d['customization']['methods'] ?? []),
        ] : null;

        $isNew = ! $this->productId;
        $product = DB::transaction(function () use ($d, $options, $customization) {
            $product = $this->productId ? Product::lockForUpdate()->findOrFail($this->productId) : new Product;

            // Order: saved uploads (staff order, first = main image), then new uploads, then stock studio photos.
            $uploads = $this->savedUploads();
            $labels = [];
            $colors = [];
            foreach ($uploads as $u) {
                $labels[$u] = $this->photoLabels[self::labelKey($u)] ?? '';
                $colors[$u] = $this->photoColors[self::labelKey($u)] ?? '';
            }
            foreach (array_values($this->pending) as $i => $file) {
                $path = $file->store('products', 'public');
                $uploads[] = $path;
                $labels[$path] = $this->pendingLabels[$i] ?? '';
                $colors[$path] = $this->pendingColors[$i] ?? '';
            }
            $photos = array_merge($uploads, $this->studioPhotos());
            $labels = array_filter(array_map(fn ($l) => is_string($l) ? mb_substr(trim($l), 0, 40) : '', $labels), fn ($l) => $l !== '');
            // Keep only colours the product still has; untagged photos show for every colour.
            $colors = array_filter($colors, fn ($c) => is_string($c) && $c !== '' && in_array($c, $d['colors'] ?? [], true));

            $product->fill([
                'category_id' => (int) $d['category_id'],
                'slug' => Index::uniqueSlug($d['slug'] ?: $d['name'], $product->id),
                'name' => trim($d['name']),
                'purchase_type' => $d['purchase_type'],
                'pricing_model' => $d['pricing_model'],
                ...self::priceFields($d),
                'tier_set' => $d['tier_set'] ?: null,
                'status' => $d['status'],
                'featured' => (bool) $d['featured'],
                'availability' => $d['availability'] ?: null,
                'summary' => trim($d['summary']) ?: null,
                'description' => trim($d['description']) ?: null,
                'badges' => collect(explode(',', $d['badges']))->map(fn ($b) => trim($b))->filter()->values()->all() ?: null,
                'sizes' => array_values($d['sizes'] ?? []),
                'options' => $options ?: null,
                'customization' => $customization,
                'limits' => ['min' => (int) $d['limits']['min'], 'bulkFrom' => (int) $d['limits']['bulkFrom']],
                'specs' => array_values(array_map(fn ($s) => [trim($s[0]), trim($s[1])], $d['specs'])) ?: null,
                'photos' => array_values(array_unique($photos)) ?: null,
                'photo_labels' => $labels ?: null,
                'photo_colors' => $colors ?: null,
            ])->save();

            $colorIds = Color::whereIn('code', $d['colors'] ?? [])->pluck('id', 'code');
            $sync = [];
            foreach (array_values($d['colors'] ?? []) as $i => $code) {
                if (isset($colorIds[$code])) {
                    $sync[$colorIds[$code]] = ['sort' => $i];
                }
            }
            $product->colors()->sync($sync);

            // Inventory: keep only keys valid for the current variants; empty = not tracked.
            $valid = array_keys($this->variantRows());
            $keep = [];
            foreach ($this->inv as $key => $qty) {
                if ($qty === '' || $qty === null || ! in_array($key, $valid, true)) {
                    continue;
                }
                $product->inventory()->updateOrCreate(['variant_key' => $key], ['qty' => (int) $qty]);
                $keep[] = $key;
            }
            $product->inventory()->whereNotIn('variant_key', $keep ?: ['__none__'])->delete();

            return $product;
        });

        $this->pending = [];
        $this->pendingLabels = [];
        $this->pendingColors = [];
        $this->photoLabels = self::labelsForForm($product->photo_labels);
        $this->photoColors = self::labelsForForm($product->photo_colors);
        $this->dirty = false;

        if ($isNew) {
            session()->flash('toast', ['message' => 'Product created — the storefront uses the new values.', 'type' => 'success']);

            return $this->redirectRoute('admin.products.edit', ['product' => $product, 'tab' => $this->tab], navigate: false);
        }

        $this->p['slug'] = $product->slug;
        $this->p['photos'] = $product->photos ?? [];
        $this->p['options'] = $product->options ?? [];
        $this->toast('Product saved — the storefront uses the new values.');

        return null;
    }

    /* ---------------- view helpers ---------------- */

    /** @return array<string, string> variant_key => label (port of tabInventory). */
    private function variantRows(): array
    {
        $rows = [];
        if (($this->p['pricing_model'] ?? null) === PricingModel::Garment->value) {
            foreach ($this->p['colors'] ?? [] as $c) {
                foreach ($this->p['sizes'] ?? [] as $s) {
                    $rows[$c.'|'.$s] = $c.' '.$s;
                }
            }

            return $rows;
        }
        foreach ($this->p['options'][0]['values'] ?? [] as $v) {
            if (! empty($v['id'])) {
                $rows[$v['id']] = $v['label'];
            }
        }

        return $rows;
    }

    /** Unsaved Product built from the form, for the mockup + price previews. */
    private function draftProduct(): Product
    {
        $d = $this->p;
        $prod = new Product;
        $prod->forceFill([
            'name' => $d['name'] ?: 'Untitled product',
            'purchase_type' => $d['purchase_type'],
            'pricing_model' => $d['pricing_model'],
            ...self::priceFields($d),
            'tier_set' => $d['tier_set'] ?: null,
            'status' => $d['status'],
            'sizes' => $d['sizes'] ?? [],
            'options' => $d['options'] ?: null,
            'customization' => $d['purchase_type'] === 'custom' ? $d['customization'] : null,
            'limits' => $d['limits'],
            'availability' => $d['availability'] ?: null,
        ]);
        if ($this->productId) {
            $prod->graphic = Product::whereKey($this->productId)->value('graphic');
        }
        $order = array_flip(array_values($d['colors'] ?? []));
        $prod->setRelation('colors', Color::whereIn('code', $d['colors'] ?? [])->get()->sortBy(fn ($c) => $order[$c->code] ?? 99)->values());
        $prod->setRelation('category', Category::find($d['category_id']));
        $prod->setRelation('inventory', collect());

        return $prod;
    }

    public function render()
    {
        $pricing = app(PricingService::class);
        $rules = $pricing->rules();
        $draft = $this->draftProduct();
        try {
            $from = $pricing->fromPrice($draft)['amount'];
        } catch (\Throwable) {
            $from = (float) ($this->p['base_price'] ?: 0);
        }
        $tierRows = [];
        if ($this->tab === 'pricing') {
            try {
                $c = $this->p['customization'] ?? null;
                $tierRows = $pricing->tierTable($draft, $c ? ['areas' => array_slice($c['areas'] ?? [], 0, 1), 'method' => $c['methods'][0] ?? null] : []);
            } catch (\Throwable) {
                $tierRows = [];
            }
        }
        $sizeChoices = array_values(array_unique(array_merge(self::ALL_SIZES, $this->p['sizes'] ?? [])));

        return view('livewire.admin.products.edit', [
            'categories' => Category::ordered()->get(['id', 'name']),
            'rules' => $rules,
            'draft' => $draft,
            'from' => $from,
            'tierRows' => $tierRows,
            'sizeChoices' => $sizeChoices,
            'variantRows' => $this->variantRows(),
            'threshold' => (int) setting('store.lowStockThreshold', 5),
            'uploadedPhotos' => $this->savedUploads(),
            'photoColorChoices' => $draft->colors,
            'previewPhoto' => $this->previewPhoto(),
            'storefrontUrl' => $this->productId ? route('product', Product::whereKey($this->productId)->value('slug')) : null,
            'builderUrl' => $this->productId && $this->p['purchase_type'] === 'custom' ? \App\Support\Links::customize(Product::find($this->productId)) : null,
        ]);
    }
}
