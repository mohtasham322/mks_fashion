<?php

namespace App\Livewire\Admin;

use App\Enums\CatalogStatus;
use App\Enums\Permission;
use App\Enums\PricingModel;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\PricingTier;
use App\Models\PrintArea;
use App\Models\PrintMethod;
use App\Models\PrintMethodAreaPrice;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\SizeSurcharge;
use App\Services\Pricing\PricingRules;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Pricing rules (admin/pricing.js): print method × location prices, setup fees, minimums, quantity tiers,
 * size surcharges, quote thresholds, delivery fees + a live calculator
 * that uses the unsaved values on the page.
 */
class Pricing extends Component
{
    use AdminComponent;

    public const AREAS = ['front', 'back', 'left-chest', 'left-sleeve', 'right-sleeve'];

    public const METHODS = ['dtf', 'screen'];

    public array $methods = [];

    public array $tiers = [];

    public array $surcharges = [];

    public array $quote = [];

    public array $shipping = [];

    public bool $dirty = false;

    /* live calculator */
    public ?int $cPid = null;

    public $cQty = 24;

    public ?string $cMethod = null;

    public array $cAreas = [];

    protected function permission(): ?Permission
    {
        return Permission::Pricing;
    }

    public function mount(): void
    {
        $this->load();
        $first = $this->calcProducts()->first();
        if ($first) {
            $this->pickProduct($first->id);
        }
    }

    private function load(): void
    {
        $areaIds = PrintArea::pluck('code', 'id');
        $this->methods = PrintMethod::with('areaPrices')->whereIn('code', self::METHODS)->orderBy('sort')->get()->mapWithKeys(function ($m) use ($areaIds) {
            $prices = [];
            foreach ($m->areaPrices as $ap) {
                $prices[$areaIds[$ap->print_area_id] ?? 'x'] = (float) $ap->price;
            }

            return [$m->code => [
                'label' => $m->label,
                'prices' => collect(self::AREAS)->mapWithKeys(fn ($a) => [$a => $prices[$a] ?? 0])->all(),
                'setup' => (float) $m->setup_fee_per_area,
                'minQty' => (int) $m->min_qty,
            ]];
        })->all();

        $this->tiers = [];
        foreach (PricingTier::orderBy('tier_set')->orderBy('min')->get() as $t) {
            $this->tiers[$t->tier_set]['label'] ??= $t->tier_set_label ?: $t->tier_set;
            $this->tiers[$t->tier_set]['tiers'][] = ['min' => (float) $t->min, 'discountPct' => (float) $t->discount_pct, 'label' => $t->label];
        }

        $this->surcharges = SizeSurcharge::orderBy('id')->pluck('amount', 'size')->map(fn ($v) => (float) $v)->all();
        $this->quote = [
            'maxInstantQty' => (int) Setting::get('quote_rules.maxInstantQty', 500),
        ];
        $this->shipping = ShippingMethod::orderBy('sort')->get()->mapWithKeys(fn ($s) => [$s->code => ['label' => $s->label, 'fee' => (float) $s->fee, 'note' => (string) $s->note, 'active' => (bool) $s->active]])->all();
    }

    public function updated($name): void
    {
        if (! str_starts_with($name, 'c')) {
            $this->dirty = true;
        }
    }

    public function addTier(string $set): void
    {
        $list = $this->tiers[$set]['tiers'] ?? [];
        $last = end($list) ?: ['min' => 1, 'discountPct' => 0];
        $this->tiers[$set]['tiers'][] = ['min' => max(2, (float) $last['min'] * 2), 'discountPct' => min(90, (float) $last['discountPct'] + 5), 'label' => 'New tier'];
        $this->dirty = true;
    }

    public function removeTier(string $set, int $i): void
    {
        if ($i === 0 || ! isset($this->tiers[$set]['tiers'][$i])) {
            return;
        }
        unset($this->tiers[$set]['tiers'][$i]);
        $this->tiers[$set]['tiers'] = array_values($this->tiers[$set]['tiers']);
        $this->dirty = true;
    }

    /* ---------------- calculator ---------------- */

    private function calcProducts()
    {
        return Product::with(['colors', 'category'])->where('status', CatalogStatus::Active)
            ->whereNotIn('pricing_model', [PricingModel::PrintQty, PricingModel::PrintMeter])
            ->orderByRaw("case when purchase_type = 'custom' then 0 else 1 end")->orderBy('name')->get();
    }

    public function updatedCPid($id): void
    {
        $this->pickProduct((int) $id);
    }

    private function pickProduct(int $id): void
    {
        $p = Product::find($id);
        if (! $p) {
            return;
        }
        $this->cPid = $p->id;
        $c = $p->customization;
        $this->cMethod = $c['methods'][0] ?? null;
        $this->cAreas = ($c['mode'] ?? null) === 'garment' && ! empty($c['areas']) ? [$c['areas'][0]] : [];
    }

    /** PricingRules overlaid with the (unsaved) values on this page. */
    private function draftRules(): array
    {
        $r = PricingRules::get();
        foreach ($this->methods as $code => $m) {
            if (! isset($r['printMethods'][$code])) {
                continue;
            }
            foreach ($m['prices'] as $a => $v) {
                $r['printMethods'][$code]['areaPrices'][$a] = (float) $v;
            }
            $r['printMethods'][$code]['setupFeePerArea'] = (float) $m['setup'];
            $r['printMethods'][$code]['minQty'] = max(1, (int) $m['minQty']);
        }
        foreach ($this->tiers as $set => $ts) {
            $list = array_map(fn ($t) => ['min' => (float) $t['min'], 'discountPct' => (float) $t['discountPct'], 'label' => (string) $t['label']], $ts['tiers'] ?? []);
            usort($list, fn ($a, $b) => $a['min'] <=> $b['min']);
            $r['tierSets'][$set] = ['label' => $ts['label'], 'tiers' => $list];
        }
        $r['sizeSurcharges'] = array_map('floatval', $this->surcharges);
        $r['quoteRules']['maxInstantQty'] = (int) $this->quote['maxInstantQty'];

        return $r;
    }

    /* ---------------- save ---------------- */

    public function save(): void
    {
        $this->validate([
            'methods.*.prices.*' => ['required', 'numeric', 'min:0'],
            'methods.*.setup' => ['required', 'numeric', 'min:0'],
            'methods.*.minQty' => ['required', 'integer', 'min:1'],
            'tiers.*.tiers.*.min' => ['required', 'numeric', 'min:0'],
            'tiers.*.tiers.*.discountPct' => ['required', 'numeric', 'min:0', 'max:90'],
            'tiers.*.tiers.*.label' => ['required', 'string', 'max:60'],
            'surcharges.*' => ['required', 'numeric', 'min:0'],
            'quote.maxInstantQty' => ['required', 'integer', 'min:1'],
            'shipping.*.label' => ['required', 'string', 'max:100'],
            'shipping.*.fee' => ['required', 'numeric', 'min:0'],
            'shipping.*.note' => ['nullable', 'string', 'max:255'],
        ], [
            'tiers.*.tiers.*.discountPct.*' => 'Tier discounts must be between 0 and 90%.',
            '*.required' => 'Fill in every price (use 0 for free).',
            '*.min' => 'Values can’t be negative.',
        ]);

        $problems = [];
        foreach ($this->tiers as $set => &$ts) {
            usort($ts['tiers'], fn ($a, $b) => (float) $a['min'] <=> (float) $b['min']);
            $mins = array_map(fn ($t) => (float) $t['min'], $ts['tiers']);
            if (($mins[0] ?? 1) > 1) {
                $problems[] = $ts['label'].': the first tier must start at quantity 1 or lower.';
            }
            if (count($mins) !== count(array_unique($mins))) {
                $problems[] = $ts['label'].': two tiers can’t start at the same quantity.';
            }
        }
        unset($ts);
        if ($problems) {
            throw ValidationException::withMessages(['tiers' => $problems[0]]);
        }

        DB::transaction(function () {
            $areaIds = PrintArea::pluck('id', 'code');
            foreach ($this->methods as $code => $m) {
                $pm = PrintMethod::where('code', $code)->first();
                if (! $pm) {
                    continue;
                }
                $pm->update(['setup_fee_per_area' => (float) $m['setup'], 'min_qty' => (int) $m['minQty']]);
                foreach ($m['prices'] as $area => $price) {
                    if (isset($areaIds[$area])) {
                        PrintMethodAreaPrice::updateOrCreate(['print_method_id' => $pm->id, 'print_area_id' => $areaIds[$area]], ['price' => (float) $price]);
                    }
                }
            }
            foreach ($this->tiers as $set => $ts) {
                PricingTier::where('tier_set', $set)->delete();
                foreach ($ts['tiers'] as $t) {
                    PricingTier::create(['tier_set' => $set, 'tier_set_label' => $ts['label'], 'min' => (float) $t['min'], 'discount_pct' => (float) $t['discountPct'], 'label' => trim($t['label'])]);
                }
            }
            foreach ($this->surcharges as $size => $amount) {
                SizeSurcharge::where('size', $size)->update(['amount' => (float) $amount]);
            }
            foreach ($this->shipping as $code => $s) {
                ShippingMethod::where('code', $code)->update(['label' => trim($s['label']), 'fee' => (float) $s['fee'], 'note' => trim((string) $s['note']) ?: null, 'active' => (bool) $s['active']]);
            }
            Setting::put('quote_rules', array_merge(Setting::get('quote_rules', []), [
                'maxInstantQty' => (int) $this->quote['maxInstantQty'],
            ]));
        });

        PricingRules::flush();
        $this->dirty = false;
        $this->load();
        $this->toast('Pricing saved — the storefront uses the new rules.');
    }

    public function render()
    {
        $products = $this->calcProducts();
        $p = $products->firstWhere('id', $this->cPid);
        $est = null;
        $garmentMode = false;
        if ($p) {
            $rules = $this->draftRules();
            $svc = new PricingService($rules);
            $garmentMode = ($p->customization['mode'] ?? null) === 'garment';
            $qty = max(1, (int) $this->cQty);
            $sizes = $p->pricing_model === PricingModel::Garment ? [(in_array('M', $p->sizes ?? [], true) ? 'M' : ($p->sizes[0] ?? 'M')) => $qty] : null;
            try {
                $est = $svc->estimate($p, [
                    'color' => $p->colors->first()?->code,
                    'options' => PricingService::defaultOptions($p),
                    'qty' => $qty,
                    'sizes' => $sizes,
                    'areas' => $garmentMode ? array_values(array_intersect($this->cAreas, $p->customization['areas'] ?? [])) : [],
                    'method' => $this->cMethod,
                ]);
            } catch (\Throwable $e) {
                $est = ['valid' => false, 'errors' => ['This product can’t be estimated here.'], 'lines' => [], 'total' => 0, 'unitAvg' => 0, 'tierDiscount' => 0, 'setupFees' => 0, 'requiresQuote' => false];
            }
        }

        return view('livewire.admin.pricing', [
            'areaLabels' => PrintArea::pluck('label', 'code'),
            'printMethodLabels' => PricingRules::get()['printMethods'] ?? [],
            'calcProducts' => $products,
            'cp' => $p,
            'est' => $est,
            'garmentMode' => $garmentMode,
            'cur' => setting('store.currencySymbol', 'Rs'),
        ]);
    }
}
