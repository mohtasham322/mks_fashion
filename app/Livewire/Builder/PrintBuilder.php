<?php

namespace App\Livewire\Builder;

use App\Livewire\Concerns\CollectsQuoteContact;
use App\Livewire\Concerns\TracksMeta;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\PrintPricingService as PP;
use App\Services\Quotes\QuoteService;
use App\Support\MetaPixel;
use App\Support\PrivateFiles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Print-only builder (no garment) — port of ui/print-builder.js. Two paths:
 *   transfers — DTF transfers / print stickers by the PIECE, several designs per order
 *   meter     — printing by the LINEAR METRE at a chosen roll width (gang sheet or individual designs)
 * Previews are illustrative only. We never infer fit or length from an uploaded image.
 */
class PrintBuilder extends Component
{
    use CollectsQuoteContact, TracksMeta, WithFileUploads;

    #[Locked]
    public string $path = 'transfers';

    #[Locked]
    public int $productId;

    #[Locked]
    public ?int $editingCartId = null;

    public ?string $material = null;

    public ?string $rollWidth = null;

    /** linear metres, kept as a string so the field can be empty */
    public string $length = '';

    public string $mode = 'gang';

    public bool $arrangement = false;

    /** @var list<array{uid: string, name: string, ref: string, width: string, height: string, unit: string, qty: string, file: ?array}> */
    public array $designs = [];

    public ?array $gangFile = null;

    public string $notes = '';

    /** uid|'gang' => TemporaryUploadedFile */
    public array $uploads = [];

    public array $problems = [];

    public ?array $added = null;

    public function mount(string $path, Product $product, ?int $cartItemId = null): void
    {
        $this->path = $path === 'meter' ? 'meter' : 'transfers';
        $this->productId = $product->id;
        $pricing = app(PricingService::class);
        $d = $pricing->printDefaults();
        $cfg = $pricing->rules()['printOnly'];

        if ($this->path === 'transfers') {
            $this->material = $d['pieceMaterial'];
            $this->designs = [$this->newDesign(100)];
        } else {
            $this->material = $d['meterMaterial'];
            $this->rollWidth = $d['rollWidth'];
            $this->length = fmt_qty(max(1, (float) $cfg['meter']['minLength']));
            $this->designs = [$this->newDesign(10)];
        }

        if ($cartItemId) {
            $this->loadCartItem($cartItemId);
        }
    }

    private function newDesign(int $qty): array
    {
        return ['uid' => 'd'.Str::lower(Str::random(8)), 'name' => '', 'ref' => '', 'width' => '', 'height' => '',
            'unit' => app(PricingService::class)->rules()['printOnly']['dimensionUnit'] ?? 'cm', 'qty' => (string) $qty, 'file' => null];
    }

    private function loadCartItem(int $id): void
    {
        try {
            $item = app(CartService::class)->find($id);
        } catch (CartException) {
            return;
        }
        if ($item->product_id !== $this->productId) {
            return;
        }
        $c = $item->config ?? [];
        $files = array_map(fn ($f) => $f + ['preview' => PrivateFiles::previewUrl($f['path'] ?? null)], $item->artwork ?? []);

        if ($this->path === 'transfers') {
            $this->material = $c['material'] ?? $this->material;
            $d = $c['design'] ?? [];
            $this->designs = [['uid' => 'd'.Str::lower(Str::random(8)), 'name' => (string) ($d['name'] ?? ''), 'ref' => (string) ($d['ref'] ?? ''),
                'width' => (string) ($d['width'] ?? ''), 'height' => (string) ($d['height'] ?? ''), 'unit' => $d['unit'] ?? 'cm',
                'qty' => (string) ($c['qty'] ?? 1), 'file' => $files[0] ?? null]];
        } else {
            $this->material = $c['material'] ?? $this->material;
            $this->rollWidth = $c['rollWidth'] ?? $this->rollWidth;
            $this->length = ! empty($c['length']) ? fmt_qty($c['length']) : '';
            $this->mode = ($c['artworkMode'] ?? 'gang') === 'individual' ? 'individual' : 'gang';
            $this->arrangement = ! empty($c['arrangement']);
            if ($this->mode === 'gang') {
                $this->gangFile = $files[0] ?? null;
            } else {
                $this->designs = array_map(fn ($d, $i) => ['uid' => 'd'.Str::lower(Str::random(8)), 'name' => (string) ($d['name'] ?? ''), 'ref' => '',
                    'width' => (string) ($d['width'] ?? ''), 'height' => (string) ($d['height'] ?? ''), 'unit' => $d['unit'] ?? 'cm',
                    'qty' => (string) ($d['repeat'] ?? 1), 'file' => $files[$i] ?? null], $c['designs'] ?? [], array_keys($c['designs'] ?? []));
            }
        }
        $this->notes = (string) $item->notes;
        $this->editingCartId = $item->id;
    }

    private function product(): Product
    {
        return Product::findOrFail($this->productId);
    }

    private function pp(): PP
    {
        return app(PricingService::class)->print();
    }

    private function index(string $uid): ?int
    {
        foreach ($this->designs as $i => $d) {
            if ($d['uid'] === $uid) {
                return $i;
            }
        }

        return null;
    }

    /* ---------------- interactions ---------------- */

    public function updatedMaterial(): void
    {
        // By the metre: keep a roll width this material is offered on
        if ($this->path === 'meter' && $this->pp()->pricePerMeter($this->material, $this->rollWidth) === null) {
            foreach ($this->pp()->rollWidths() as $r) {
                if ($this->pp()->pricePerMeter($this->material, $r['id']) !== null) {
                    $this->rollWidth = $r['id'];
                    break;
                }
            }
        }
    }

    public function updatedUploads($value, string $key): void
    {
        $this->validateOnly('uploads.'.$key, ['uploads.'.$key => PrivateFiles::rules()], PrivateFiles::messages('uploads.'.$key));
        $meta = PrivateFiles::store($this->uploads[$key]);
        unset($this->uploads[$key]);

        if ($key === 'gang') {
            $this->gangFile = $meta;
        } elseif (($i = $this->index($key)) !== null) {
            $this->designs[$i]['file'] = $meta;
            if (trim($this->designs[$i]['name']) === '') {
                $this->designs[$i]['name'] = Str::limit(trim(preg_replace('/[-_]+/', ' ', pathinfo($meta['fileName'], PATHINFO_FILENAME))), 60, '');
            }
        }
        $this->dispatch('toast', message: '“'.$meta['fileName'].'” added.', type: 'success');
    }

    public function removeFile(string $key): void
    {
        if ($key === 'gang') {
            $this->gangFile = null;
        } elseif (($i = $this->index($key)) !== null) {
            $this->designs[$i]['file'] = null;
        }
    }

    public function addDesign(): void
    {
        $this->designs[] = $this->newDesign($this->path === 'meter' ? 10 : 100);
    }

    public function removeDesign(string $uid): void
    {
        if (count($this->designs) > 1) {
            $this->designs = array_values(array_filter($this->designs, fn ($d) => $d['uid'] !== $uid));
        }
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'individual' ? 'individual' : 'gang';
        $m = app(PricingService::class)->rules()['printOnly']['meter'];
        if ($this->mode === 'individual') {
            // Individual designs: length is only an optional customer estimate, so start empty
            $this->length = '';
            if (! empty($m['arrangement']['enabled'])) {
                $this->arrangement = true;
            }
        } else {
            $this->arrangement = false;
            if (! (float) $this->length) {
                $this->length = fmt_qty(max(1, (float) $m['minLength']));
            }
        }
    }

    public function stepLength(int $dir): void
    {
        $m = app(PricingService::class)->rules()['printOnly']['meter'];
        $st = ! empty($m['allowDecimal']) ? (float) $m['lengthStep'] : 1;
        $v = max((float) $m['minLength'], round(((float) $this->length + $st * $dir) * 1000) / 1000);
        $this->length = fmt_qty($v);
    }

    /* ---------------- config → engine ---------------- */

    private function transferConfig(array $d): array
    {
        return ['material' => $this->material, 'design' => ['name' => trim($d['name']), 'ref' => trim($d['ref']),
            'width' => (float) $d['width'], 'height' => (float) $d['height'], 'unit' => $d['unit']], 'qty' => (int) $d['qty']];
    }

    private function meterConfig(): array
    {
        return [
            'material' => $this->material, 'rollWidth' => $this->rollWidth,
            'length' => $this->length === '' ? 0 : (float) $this->length,
            'artworkMode' => $this->mode, 'arrangement' => $this->arrangement,
            'designs' => $this->mode === 'individual' ? array_map(fn ($d) => [
                'name' => trim($d['name']), 'width' => (float) $d['width'], 'height' => (float) $d['height'], 'unit' => $d['unit'], 'repeat' => (int) $d['qty'],
            ], $this->designs) : [],
        ];
    }

    private function est(array $config): array
    {
        return app(PricingService::class)->estimate($this->product(), $config);
    }

    /** @return list<string> */
    private function validationProblems(): array
    {
        $errs = [];
        if ($this->path === 'transfers') {
            foreach ($this->designs as $i => $d) {
                $n = 'Design '.($i + 1).': ';
                if (! $d['file']) {
                    $errs[] = $n.'upload the artwork.';
                }
                if (trim($d['name']) === '') {
                    $errs[] = $n.'enter a design name.';
                }
                foreach ($this->est($this->transferConfig($d))['errors'] as $x) {
                    $errs[] = $n.$x;
                }
            }
        } else {
            if ($this->mode === 'gang' && ! $this->gangFile) {
                $errs[] = 'Upload your gang sheet.';
            }
            if ($this->mode === 'individual') {
                foreach ($this->designs as $i => $d) {
                    if (! $d['file']) {
                        $errs[] = 'Design '.($i + 1).': upload the artwork.';
                    }
                    if (trim($d['name']) === '') {
                        $errs[] = 'Design '.($i + 1).': enter a design name.';
                    }
                }
            }
            $errs = array_merge($errs, $this->est($this->meterConfig())['errors']);
        }

        return $errs;
    }

    private function artworkFor(array $d, int $i): array
    {
        return ($d['file'] ?? []) + [
            'area' => $this->path === 'meter' ? 'design-'.($i + 1) : 'design', 'kind' => 'design',
            'designName' => trim($d['name']), 'ref' => trim($d['ref']) ?: null,
            'width' => (float) $d['width'], 'height' => (float) $d['height'], 'dimUnit' => $d['unit'], 'qty' => (int) $d['qty'],
        ];
    }

    /** @return list<array{config: array, artwork: array, notes: string}> */
    private function payloads(): array
    {
        if ($this->path === 'transfers') {
            return array_map(fn ($d) => ['config' => $this->transferConfig($d), 'artwork' => [$this->artworkFor($d, 0)], 'notes' => $this->notes], $this->designs);
        }
        $roll = $this->pp()->rollWidth($this->rollWidth);
        $art = $this->mode === 'gang'
            ? [($this->gangFile ?? []) + ['area' => 'gang-sheet', 'kind' => 'gang-sheet', 'designName' => 'Gang sheet',
                'width' => $roll['widthCm'] ?? null, 'height' => (float) $this->length ? round((float) $this->length * 100) : null, 'dimUnit' => 'cm', 'qty' => 1]]
            : array_map(fn ($d, $i) => $this->artworkFor($d, $i), $this->designs, array_keys($this->designs));

        return [['config' => $this->meterConfig(), 'artwork' => $art, 'notes' => $this->notes]];
    }

    /* ---------------- actions ---------------- */

    public function addToCart(CartService $cart): void
    {
        $this->problems = $this->validationProblems();
        if ($this->problems) {
            $this->dispatch('builder-problems');

            return;
        }
        $product = $this->product();
        $payloads = $this->payloads();

        try {
            if ($this->editingCartId) {
                $cart->replace($cart->find($this->editingCartId), $payloads[0]);
                session()->flash('toast', ['message' => 'Cart item updated.', 'type' => 'success']);
                $this->redirectRoute('cart', navigate: false);

                return;
            }
            $items = count($payloads) > 1
                ? $cart->addMany(array_map(fn ($p) => ['product' => $product, 'payload' => $p], $payloads))
                : collect([$cart->add($product, $payloads[0])]);
        } catch (CartException $e) {
            $this->problems = [$e->getMessage()];
            $this->dispatch('builder-problems');

            return;
        }

        $this->trackMeta('AddToCart', MetaPixel::linesData($items, (float) $items->sum('line_total'), [
            'content_name' => $product->name,
            'content_category' => $product->category?->name,
        ]));
        $this->dispatch('cart-updated', count: $cart->count());
        $this->added = $items->map(fn (CartItem $i) => [
            'title' => $i->order_type->value === 'meter' ? 'Printing by the metre' : (($i->config['design']['name'] ?? '') ?: 'Design'),
            'qty' => \App\Support\LineFormatter::qtyText($i),
            'total' => (float) $i->line_total,
            'requiresQuote' => (bool) $i->requires_quote,
        ])->all();
    }

    public function openQuote(): void
    {
        $this->problems = $this->validationProblems();
        if ($this->problems) {
            $this->dispatch('builder-problems');

            return;
        }
        $this->prefillContact();
        $this->qNotes = $this->qNotes ?: $this->notes;
        $this->showQuote = true;
        $this->sentQuote = null;
    }

    public function submitQuote(QuoteService $quotes): void
    {
        $this->validateContact();
        $product = $this->product();
        $payloads = $this->payloads();
        $layout = $this->path === 'meter' && ($this->mode === 'individual' || $this->arrangement);

        $items = [];
        $files = [];
        foreach ($payloads as $p) {
            $e = $this->est($p['config']);
            $layout = $layout || ! empty($e['layoutReview']);
            $items[] = [
                'product_id' => $product->id, 'name' => $product->name,
                'order_type' => $this->path === 'meter' ? 'meter' : 'transfer', 'unit' => $this->path === 'meter' ? 'm' : 'pcs',
                'qty' => (float) $e['qty'],
                'config' => $p['config'] + ['indicativeTotal' => ! empty($e['valid']) && ($e['priced'] ?? true) ? $e['total'] : null],
                'mockup' => ['kind' => 'sheet', 'color' => 'clear', 'art' => $p['artwork'][0]['preview'] ?? null],
            ];
            array_push($files, ...$p['artwork']);
        }

        $quote = $quotes->create($this->contactPayload(), $items, $files, $this->qDeadline ?: null, $this->qNotes,
            'print-only builder', $layout, Auth::user());
        $this->sentQuote = $quote->number;
        $this->reset('qDeadline', 'qConsent');
    }

    public function closeAdded(): void
    {
        $this->added = null;
    }

    /* ---------------- render ---------------- */

    public function render()
    {
        $pricing = app(PricingService::class);
        $rules = $pricing->rules();
        $pp = $pricing->print();

        $lines = [];
        $total = 0;
        $allValid = true;
        $anyReview = false;
        $meterEst = null;
        if ($this->path === 'transfers') {
            foreach ($this->designs as $d) {
                $e = $this->est($this->transferConfig($d));
                $lines[$d['uid']] = $e;
                $allValid = $allValid && $e['valid'];
                $anyReview = $anyReview || $e['layoutReview'] || $e['requiresQuote'];
                if ($e['valid'] && ! $e['layoutReview']) {
                    $total += $e['total'];
                }
            }
        } else {
            $meterEst = $this->est($this->meterConfig());
            $allValid = $meterEst['valid'];
            $anyReview = $meterEst['layoutReview'] || $meterEst['requiresQuote'];
            $total = $meterEst['valid'] ? $meterEst['total'] : 0;
        }

        return view('livewire.builder.print-builder', [
            'rules' => $rules,
            'cfg' => $rules['printOnly'],
            'pp' => $pp,
            'materials' => $pp->materials($this->path === 'meter' ? 'meter' : 'pieces'),
            'rolls' => $pp->rollWidths(),
            'roll' => $pp->rollWidth($this->rollWidth),
            'mat' => $pp->material($this->material),
            'lines' => $lines,
            'meterEst' => $meterEst,
            'total' => $total,
            'allValid' => $allValid,
            'anyReview' => $anyReview,
            'accept' => '.png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf',
        ]);
    }
}
