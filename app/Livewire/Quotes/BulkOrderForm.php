<?php

namespace App\Livewire\Quotes;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\Quote;
use App\Models\SavedDesign;
use App\Rules\Phone;
use App\Services\Cart\CartService;
use App\Services\Pricing\PricingService;
use App\Services\Quotes\QuoteService;
use App\Support\Mockup;
use App\Support\PrivateFiles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Bulk order / quote request (port of pages/bulk-order.js).
 * Prefill: ?product=slug | ?design=savedDesignId | ?from=cart (cart lines flagged "quote required").
 * Print-only services have their own builder with a quote option, so they aren't offered here.
 */
class BulkOrderForm extends Component
{
    use WithFileUploads;

    public const MAX_FILES = 8;

    /** @var list<array> line items */
    public array $items = [];

    /** @var list<array> stored artwork entries */
    public array $files = [];

    /** Livewire multi-upload slot */
    public array $newFiles = [];

    #[Locked]
    public array $cartItemIds = [];

    #[Locked]
    public string $source = 'bulk order form';

    public ?string $prefillNote = null;

    public string $deadline = '';

    public bool $flexible = false;

    public string $instructions = '';

    public string $name = '';

    public string $company = '';

    public string $email = '';

    public string $phone = '';

    public string $city = '';

    public string $preferred = 'whatsapp';

    public bool $consent = false;

    public ?array $sent = null;

    public function mount(?int $design = null, bool $fromCart = false): void
    {
        // ?product= is read here rather than as a typed prop, so a crafted array value can't throw.
        $product = request()->query('product');
        $product = is_string($product) && $product !== '' ? $product : null;

        if ($u = Auth::user()) {
            $this->name = $u->name;
            $this->email = $u->email;
            $this->phone = (string) $u->phone;
            $this->city = (string) $u->city;
            $this->company = (string) $u->company;
        }

        $products = $this->products()->keyBy('id');

        if ($fromCart) {
            $lines = app(CartService::class)->items()->filter(fn (CartItem $i) => $i->requires_quote && $products->has($i->product_id));
            foreach ($lines as $i) {
                $c = $i->config ?? [];
                $this->items[] = $this->newItem($products[$i->product_id], [
                    'color' => $c['color'] ?? null, 'options' => $c['options'] ?? null, 'sizes' => $c['sizes'] ?? [],
                    'qty' => (int) $i->qty, 'areas' => $c['areas'] ?? null, 'method' => $c['method'] ?? null,
                ]);
                foreach ($i->artwork ?? [] as $f) {
                    $this->files[] = $f;
                }
                $this->cartItemIds[] = $i->id;
            }
            if ($lines->isNotEmpty()) {
                $this->source = 'cart';
                $this->prefillNote = 'We’ve added the '.plural($lines->count(), 'cart item').' that need a quote. They’ll be removed from your cart when you submit.';
            }
        } elseif ($design && Auth::check() && ($d = SavedDesign::query()->where('user_id', Auth::id())->find($design)) && $products->has($d->product_id)) {
            $c = $d->state['config'] ?? [];
            $this->items[] = $this->newItem($products[$d->product_id], [
                'color' => $c['color'] ?? null, 'options' => $c['options'] ?? null, 'sizes' => $c['sizes'] ?? [], 'qty' => $c['qty'] ?? 25,
                'areas' => $c['areas'] ?? null, 'method' => $c['method'] ?? null,
            ]);
            foreach ($d->state['art'] ?? [] as $area => $f) {
                $this->files[] = $f + ['area' => $area];
            }
            $this->instructions = (string) ($d->state['notes'] ?? '');
            $this->source = 'design builder';
            $this->prefillNote = 'Prefilled from your design “'.$d->name.'”. Adjust quantities as needed.';
        } elseif ($product && ($p = $products->firstWhere('slug', $product))) {
            $this->items[] = $this->newItem($p);
        }

        if (! $this->items) {
            $this->items[] = $this->newItem(null);
        }
    }

    /* ---------------- data ---------------- */

    private ?Collection $productList = null;

    private function products(): Collection
    {
        return $this->productList ??= Product::query()->active()->with('colors', 'category')->orderBy('category_id')->orderBy('id')->get()
            ->reject(fn (Product $p) => in_array($p->customizationMode(), ['transfers', 'meter'], true))->values();
    }

    private function product(array $it): ?Product
    {
        return is_numeric($it['productId']) ? $this->products()->firstWhere('id', (int) $it['productId']) : null;
    }

    private function newItem(?Product $p, array $preset = []): array
    {
        $it = [
            'uid' => 'li'.Str::lower(Str::random(8)),
            'productId' => $p ? (string) $p->id : '',
            'other' => '',
            'color' => $preset['color'] ?? $p?->colors->first()?->code,
            'options' => $preset['options'] ?? ($p ? PricingService::defaultOptions($p) : []),
            'sizes' => $preset['sizes'] ?? [],
            'qty' => (string) ($preset['qty'] ?? 25),
            'areas' => $preset['areas'] ?? [],
            'method' => $preset['method'] ?? null,
        ];
        if ($p && $p->customizationMode() === 'garment') {
            if (empty($preset['areas'])) {
                $it['areas'] = [$p->customization['areas'][0]];
            }
            if (empty($preset['method'])) {
                $methods = $p->customization['methods'];
                $it['method'] = end($methods);
            }
            if (! $it['sizes']) {
                foreach (array_slice($p->sizes ?? [], 1, 3) as $s) {
                    $it['sizes'][$s] = 10;
                }
            }
        }

        return $it;
    }

    private function itemConfig(array $it, Product $p): array
    {
        $c = ['color' => $it['color'], 'options' => $it['options']];
        if ($p->pricing_model?->value === 'garment') {
            $c['sizes'] = array_filter(array_map('intval', $it['sizes']), fn ($q) => $q > 0);
        } else {
            $c['qty'] = (int) $it['qty'];
        }
        if ($p->customizationMode() === 'garment') {
            $c['areas'] = $it['areas'];
            $c['method'] = $it['method'];
        }

        return $c;
    }

    private function estimateFor(array $it): ?array
    {
        $p = $this->product($it);

        return $p && $it['method'] !== 'advise' ? app(PricingService::class)->estimate($p, $this->itemConfig($it, $p)) : null;
    }

    /* ---------------- items ---------------- */

    public function updatedItems($value, string $key): void
    {
        // Changing the product resets that line (bulk-order.js)
        if (preg_match('/^(\d+)\.productId$/', $key, $m)) {
            $i = (int) $m[1];
            $p = $this->products()->firstWhere('id', (int) $value);
            $fresh = $this->newItem($p);
            $fresh['uid'] = $this->items[$i]['uid'];
            $fresh['productId'] = (string) $value;
            $this->items[$i] = $fresh;
        }
    }

    public function addItem(): void
    {
        $this->items[] = $this->newItem(null);
    }

    public function removeItem(string $uid): void
    {
        if (count($this->items) > 1) {
            $this->items = array_values(array_filter($this->items, fn ($i) => $i['uid'] !== $uid));
        }
    }

    /* ---------------- files ---------------- */

    public function updatedNewFiles(): void
    {
        $this->resetErrorBag('newFiles');
        $room = self::MAX_FILES - count($this->files);
        $incoming = array_values(array_filter((array) $this->newFiles));
        if (count($incoming) > $room) {
            $this->addError('newFiles', 'You can attach up to '.self::MAX_FILES.' files. '.(count($incoming) - $room).' file(s) were skipped.');
            $incoming = array_slice($incoming, 0, max(0, $room));
        }
        foreach ($incoming as $n => $file) {
            $v = validator(['f' => $file], ['f' => PrivateFiles::rules()], PrivateFiles::messages('f'));
            if ($v->fails()) {
                $this->addError('newFiles', $file->getClientOriginalName().': '.$v->errors()->first('f'));

                continue;
            }
            $this->files[] = PrivateFiles::store($file);
        }
        $this->newFiles = [];
    }

    public function removeFile(int $index): void
    {
        unset($this->files[$index]);
        $this->files = array_values($this->files);
    }

    /* ---------------- submit ---------------- */

    public function submit(QuoteService $quotes, CartService $cart): void
    {
        $rules = [
            'deadline' => ['required', 'date', 'after_or_equal:'.now()->addDays(2)->toDateString()],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', new Phone],
            'city' => ['required', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:150'],
            'preferred' => ['required', 'in:whatsapp,phone,email'],
            'instructions' => ['nullable', 'string', 'max:1500'],
            'consent' => ['accepted'],
        ];
        $messages = [
            'deadline.after_or_equal' => 'Deadline must be at least 2 days from today.',
            'consent.accepted' => 'Please confirm we may contact you about this request.',
        ];
        foreach ($this->items as $i => $it) {
            $label = 'Item '.($i + 1).': ';
            $rules["items.$i.productId"] = ['required'];
            $messages["items.$i.productId.required"] = $label.'choose a product.';
            if ($it['productId'] === 'other') {
                $rules["items.$i.other"] = ['required', 'string', 'max:1000'];
                $rules["items.$i.qty"] = ['required', 'integer', 'min:1'];
                $messages["items.$i.other.required"] = $label.'describe what you need.';
                $messages["items.$i.qty.min"] = $label.'enter a quantity.';
            }
        }
        $this->validate($rules, $messages, ['name' => 'full name', 'phone' => 'phone number']);

        // Per-item checks that depend on the product
        foreach ($this->items as $i => $it) {
            $p = $this->product($it);
            if (! $p) {
                continue;
            }
            $q = PricingService::totalQty($this->itemConfig($it, $p));
            if ($q <= 0) {
                $this->addError("items.$i.qty", 'Item '.($i + 1).': '.($p->pricing_model?->value === 'garment' ? 'enter at least one size quantity.' : 'enter a quantity.'));
            }
            if ($p->customizationMode() === 'garment' && ! $it['areas']) {
                $this->addError("items.$i.areas", 'Item '.($i + 1).': choose at least one print location.');
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $firstPreview = collect($this->files)->first(fn ($f) => ! empty($f['preview']))['preview'] ?? null;
        $items = array_map(function ($it) use ($firstPreview) {
            $p = $this->product($it);
            if (! $p) {
                return ['product_id' => null, 'name' => 'Custom request: '.Str::limit(trim($it['other']), 120), 'order_type' => 'custom', 'unit' => 'pcs',
                    'qty' => (int) $it['qty'], 'config' => ['notes' => trim($it['other'])], 'mockup' => null];
            }
            $c = $this->itemConfig($it, $p) + ['method' => $it['method']];

            return [
                'product_id' => $p->id, 'name' => $p->name, 'order_type' => $p->orderType()->value, 'unit' => 'pcs',
                'qty' => PricingService::totalQty($c), 'config' => $c,
                'mockup' => ['kind' => Mockup::forProduct($p)['kind'], 'color' => $c['color'] ?? 'white', 'art' => $firstPreview],
            ];
        }, $this->items);

        $instructions = trim($this->instructions).($this->flexible ? "\n(Deadline is flexible.)" : '');
        $quote = $quotes->create([
            'name' => trim($this->name), 'email' => trim($this->email), 'phone' => trim($this->phone),
            'company' => trim($this->company), 'city' => trim($this->city), 'preferred' => $this->preferred,
        ], $items, $this->files, $this->deadline, $instructions, $this->source, false, Auth::user());

        if ($this->cartItemIds) {
            $cart->clearItems($this->cartItemIds);
            $this->dispatch('cart-updated', count: $cart->count());
        }

        $this->sent = ['number' => $quote->number, 'firstName' => strtok($this->name, ' ')];
        $this->dispatch('quote-sent');
    }

    public function render()
    {
        $estimates = [];
        $totalQty = 0;
        $total = 0;
        $allPriced = true;
        foreach ($this->items as $it) {
            $est = $this->estimateFor($it);
            $estimates[$it['uid']] = $est;
            $totalQty += $est ? $est['qty'] : (int) $it['qty'];
            if ($est && $est['valid']) {
                $total += $est['total'];
            } else {
                $allPriced = false;
            }
        }

        return view('livewire.quotes.bulk-order-form', [
            'products' => $this->products(),
            'groups' => $this->products()->groupBy(fn ($p) => $p->category?->name ?? 'Other'),
            'rules' => app(PricingService::class)->rules(),
            'estimates' => $estimates,
            'totalQty' => $totalQty,
            'total' => $total,
            'allPriced' => $allPriced,
            'sentQuote' => $this->sent ? Quote::query()->with('items.product')->firstWhere('number', $this->sent['number']) : null,
        ]);
    }

    /** Used by the view to resolve a line's product. */
    public function productFor(array $it): ?Product
    {
        return $this->product($it);
    }
}
