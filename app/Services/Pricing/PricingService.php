<?php

namespace App\Services\Pricing;

use App\Enums\PricingModel;
use App\Models\Product;

/**
 * Server-side port of frontend/assets/js/core/pricing-engine.js.
 * Every result is INDICATIVE; final prices are confirmed by the MKS team.
 *
 * Print-only estimates (transfers by quantity, printing by the metre) are delegated to
 * PrintPricingService, so estimate() is the single entry point for every product.
 *
 * Line config shape (shared by builder, cart, quotes):
 *   color, options{}, sizes{size: qty} | qty, areas[], method
 */
class PricingService
{
    private array $rules;

    private ?PrintPricingService $print = null;

    public function __construct(?array $rules = null)
    {
        $this->rules = $rules ?? PricingRules::get();
    }

    public function rules(): array
    {
        return $this->rules;
    }

    /* ---------------- small helpers (P.*) ---------------- */

    public static function totalQty(array $config): int
    {
        if (! empty($config['sizes'])) {
            return (int) array_sum(array_map('intval', $config['sizes']));
        }

        return max(0, (int) ($config['qty'] ?? 0));
    }

    /** @return array{tier: ?array, next: ?array, all: list<array>} */
    public function tierFor(?string $tierSetId, float $qty): array
    {
        $set = $this->tierSet($tierSetId);
        usort($set, fn ($a, $b) => $a['min'] <=> $b['min']);
        $current = $set[0] ?? null;
        $next = null;
        foreach ($set as $i => $t) {
            if ($qty >= $t['min']) {
                $current = $t;
                $next = $set[$i + 1] ?? null;
            }
        }
        if ($set && $qty < $set[0]['min']) {
            $next = $set[0];
        }

        return ['tier' => $current, 'next' => $next, 'all' => $set];
    }

    public static function optionDelta(Product $product, array $options = []): float
    {
        $sum = 0.0;
        foreach ($product->options ?? [] as $opt) {
            $sel = $options[$opt['id']] ?? ($opt['values'][0]['id'] ?? null);
            foreach ($opt['values'] as $v) {
                if ($v['id'] === $sel) {
                    $sum += (float) ($v['priceDelta'] ?? 0);
                }
            }
        }

        return $sum;
    }

    public static function defaultOptions(Product $product): array
    {
        $o = [];
        foreach ($product->options ?? [] as $opt) {
            if (isset($opt['values'][0])) {
                $o[$opt['id']] = $opt['values'][0]['id'];
            }
        }

        return $o;
    }

    public function sizeSurcharge(string $size): float
    {
        return (float) ($this->rules['sizeSurcharges'][$size] ?? 0);
    }

    public function printPerUnit(?string $method, array $areas): float
    {
        $m = $this->rules['printMethods'][$method] ?? null;
        if (! $m) {
            return 0;
        }

        return (float) array_sum(array_map(fn ($a) => $m['areaPrices'][$a] ?? 0, $areas));
    }

    /**
     * "From" price shown on cards: cheapest unit before print/tier.
     *
     * @return array{amount: float, unit: string, short: ?string}
     */
    public function fromPrice(Product $product): array
    {
        $mode = $product->customizationMode();

        if ($mode === 'transfers') {
            $prices = array_column($this->rules['printOnly']['transfers']['sizeBands'] ?? [], 'price');

            return ['amount' => $prices ? (float) min($prices) : 0, 'unit' => 'per piece', 'short' => '/ pc'];
        }
        if ($mode === 'meter') {
            $prices = [];
            foreach ($this->rules['printOnly']['meter']['pricePerMeter'] ?? [] as $byWidth) {
                foreach ($byWidth as $p) {
                    if ($p > 0) {
                        $prices[] = (float) $p;
                    }
                }
            }

            return ['amount' => $prices ? min($prices) : 0, 'unit' => 'per linear m', 'short' => '/ linear m'];
        }

        $minDelta = 0.0;
        foreach ($product->options ?? [] as $opt) {
            $minDelta += (float) min(array_map(fn ($v) => $v['priceDelta'] ?? 0, $opt['values']));
        }

        $amount = (float) $product->base_price + $minDelta;
        // Discount: the original (crossed-out) price and the % off, for cards and search.
        $was = $product->onSale() ? (float) $product->compare_at_price + $minDelta : null;

        return [
            'amount' => $amount,
            'unit' => $mode === 'garment' ? 'blank, before print' : 'each',
            'short' => null,
            'was' => $was,
            'off' => Product::percentOff($was, $amount),
        ];
    }

    /* ---------------- main estimate (P.estimate) ---------------- */

    public function print(): PrintPricingService
    {
        return $this->print ??= new PrintPricingService($this->rules, $this);
    }

    public function estimate(Product $product, array $config): array
    {
        // Print-only products (no garment) have their own rules
        $pm = $product->customizationMode();
        if ($pm === 'transfers') {
            return $this->print()->transfer($config);
        }
        if ($pm === 'meter') {
            return $this->print()->meter($config);
        }

        $out = [
            'qty' => self::totalQty($config), 'lines' => [], 'perUnit' => [], 'setupFees' => 0.0, 'gross' => 0.0,
            'tierDiscount' => 0.0, 'total' => 0.0, 'unitAvg' => 0.0, 'tier' => null, 'nextTier' => null,
            'requiresQuote' => false, 'quoteReasons' => [], 'errors' => [], 'warnings' => [],
            'requiresArtworkApproval' => $product->isCustomizable(),
        ];
        $qr = $this->rules['quoteRules'] ?? [];
        $custom = $product->customization;
        $mode = $custom ? $custom['mode'] : ($product->pricing_model === PricingModel::Garment ? 'garment-standard' : 'variant-standard');
        $optDelta = self::optionDelta($product, $config['options'] ?? []);
        $limits = $product->limits ?? [];

        if ($out['qty'] <= 0) {
            $out['errors'][] = 'Enter a quantity of at least 1.';
        }
        if (($limits['min'] ?? 1) > 1 && $out['qty'] > 0 && $out['qty'] < $limits['min']) {
            $out['errors'][] = 'Minimum order for this product is '.$limits['min'].' pieces.';
        }

        // --- garment-based lines (custom or standard) ---
        if ($mode === 'garment' || $mode === 'garment-standard') {
            $unitBase = (float) $product->base_price + $optDelta;
            $garments = 0.0;
            $surchargeTotal = 0.0;
            $sizes = $config['sizes'] ?? [];
            foreach ($sizes as $s => $q) {
                $q = (int) $q;
                if (! $q) {
                    continue;
                }
                $sur = $this->sizeSurcharge((string) $s);
                $surchargeTotal += $sur * $q;
                $garments += ($unitBase + $sur) * $q;
            }
            if (! $sizes && ! empty($config['qty'])) {
                $garments = $unitBase * $out['qty'];
            }
            $out['lines'][] = ['label' => ($mode === 'garment' ? 'Garments' : 'Items').' × '.$out['qty'], 'amount' => $garments];
            $out['perUnit'][] = ['label' => $mode === 'garment' ? 'Garment' : 'Item', 'amount' => $unitBase];
            if ($optDelta) {
                $out['perUnit'][] = ['label' => 'Option upgrade (incl. above)', 'amount' => $optDelta, 'info' => true];
            }
            if ($surchargeTotal) {
                $out['lines'][] = ['label' => 'Larger size surcharge (incl. above)', 'amount' => $surchargeTotal, 'info' => true];
            }
            $out['gross'] += $garments;

            if ($mode === 'garment') {
                $areas = $config['areas'] ?? [];
                $method = $config['method'] ?? ($custom['methods'][0] ?? null);
                $m = $this->rules['printMethods'][$method] ?? null;
                if (! $areas) {
                    $out['errors'][] = 'Choose at least one print location.';
                }
                if (! $m) {
                    $out['errors'][] = 'Choose a print method.';
                }
                if ($m) {
                    $ppu = $this->printPerUnit($method, $areas);
                    if ($ppu) {
                        $n = count($areas);
                        $out['perUnit'][] = ['label' => $m['short'].' print × '.$n.($n === 1 ? ' location' : ' locations'), 'amount' => $ppu];
                        $out['lines'][] = ['label' => $m['label'].' ('.$n.' × '.$out['qty'].')', 'amount' => $ppu * $out['qty']];
                        $out['gross'] += $ppu * $out['qty'];
                    }
                    if ($m['setupFeePerArea'] && $areas) {
                        $out['setupFees'] = $m['setupFeePerArea'] * count($areas);
                    }
                    if ($m['minQty'] > 1 && $out['qty'] > 0 && $out['qty'] < $m['minQty']) {
                        $out['errors'][] = $m['label'].' needs at least '.$m['minQty'].' pieces. Increase the quantity or choose DTF.';
                    }
                }
            }
        }

        // --- sheet / fixed / standard variant lines ---
        if (in_array($mode, ['sheet', 'fixed', 'variant-standard'], true)) {
            $unit = (float) $product->base_price + $optDelta;
            $out['perUnit'][] = ['label' => 'Unit price', 'amount' => $unit];
            $out['lines'][] = ['label' => 'Items × '.$out['qty'], 'amount' => $unit * $out['qty']];
            $out['gross'] += $unit * $out['qty'];
        }

        // --- quantity tier ---
        $t = $this->tierFor($product->tier_set, $out['qty']);
        $out['tier'] = $t['tier'];
        if ($t['tier'] && $t['tier']['discountPct'] && $out['gross']) {
            $out['tierDiscount'] = round($out['gross'] * $t['tier']['discountPct'] / 100);
        }
        if ($t['next'] && $out['qty'] > 0) {
            $out['nextTier'] = [
                'min' => $t['next']['min'], 'discountPct' => $t['next']['discountPct'],
                'needed' => $t['next']['min'] - $out['qty'], 'label' => $t['next']['label'],
            ];
        }

        // --- quote rules ---
        if (! empty($qr['maxInstantQty']) && $out['qty'] > $qr['maxInstantQty']) {
            $out['requiresQuote'] = true;
            $out['quoteReasons'][] = 'Orders above '.$qr['maxInstantQty'].' pieces are priced by quote.';
        }
        foreach ($config['options'] ?? [] as $val) {
            if (in_array($val, $qr['quoteOnlyOptionIds'] ?? [], true)) {
                $out['requiresQuote'] = true;
                $out['quoteReasons'][] = 'This option is priced by quote.';
            }
        }
        if ($product->availability === 'quote_only') {
            $out['requiresQuote'] = true;
            $out['quoteReasons'][] = 'This product is priced by quote.';
        }

        $out['gross'] = round($out['gross']);
        $out['total'] = round($out['gross'] - $out['tierDiscount'] + $out['setupFees']);
        $out['unitAvg'] = $out['qty'] ? round($out['total'] / $out['qty']) : 0;
        $out['valid'] = $out['errors'] === [];

        return $out;
    }

    /**
     * Rows for the product page bulk-pricing table (P.tierTable).
     *
     * @return list<array{range: string, min: float, discountPct: float, label: string, unit: float}>
     */
    public function tierTable(Product $product, array $config = []): array
    {
        $pm = $product->customizationMode();
        if ($pm === 'transfers' || $pm === 'meter') {
            $po = $this->rules['printOnly'];
            $isM = $pm === 'meter';
            $setId = $isM ? ($po['meter']['tierSet'] ?? 'meter') : ($po['transfers']['tierSet'] ?? 'dtf');
            if ($isM) {
                $d = $this->printDefaults();
                $unitPrice = (float) ($po['meter']['pricePerMeter'][$d['meterMaterial']][$d['rollWidth']] ?? 0);
            } else {
                $bands = array_column($po['transfers']['sizeBands'] ?? [], 'price');
                $unitPrice = $bands ? (float) min($bands) : 0;
            }
            $ts = $this->rules['tierSets'][$setId]['tiers'] ?? [];

            return array_map(function ($t, $i) use ($ts, $isM, $unitPrice) {
                $nx = $ts[$i + 1] ?? null;
                $range = $isM
                    ? fmt_qty($t['min']).($nx ? '–'.fmt_qty($nx['min']) : '+').' m'
                    : fmt_qty($t['min']).($nx ? '–'.fmt_qty($nx['min'] - 1) : '+');

                return ['range' => $range, 'min' => $t['min'], 'discountPct' => $t['discountPct'], 'label' => $t['label'],
                    'unit' => round($unitPrice * (1 - $t['discountPct'] / 100))];
            }, $ts, array_keys($ts));
        }

        $unit = $this->estimate($product, array_merge($config, ['sizes' => null, 'qty' => 1]))['gross']; // single-unit gross (incl. default print for custom)
        $tiers = $this->tierSet($product->tier_set);

        return array_map(function ($t, $i) use ($tiers, $unit) {
            $next = $tiers[$i + 1] ?? null;

            return [
                'range' => $next ? fmt_qty($t['min']).'–'.fmt_qty($next['min'] - 1) : fmt_qty($t['min']).'+',
                'min' => $t['min'], 'discountPct' => $t['discountPct'], 'label' => $t['label'],
                'unit' => round($unit * (1 - $t['discountPct'] / 100)),
            ];
        }, $tiers, array_keys($tiers));
    }

    /** First active material per path + first active roll width (MKS.printPricing.defaults). */
    public function printDefaults(): array
    {
        $pp = $this->print();

        return [
            'pieceMaterial' => $pp->materials('pieces')[0]['id'] ?? null,
            'meterMaterial' => $pp->materials('meter')[0]['id'] ?? null,
            'rollWidth' => $pp->rollWidths()[0]['id'] ?? null,
            'unit' => $this->rules['printOnly']['dimensionUnit'] ?? 'cm',
        ];
    }

    /** Cart badge count: garments count per piece; print-only lines and quoted jobs count as 1. */
    public static function countUnits(string $unit, ?string $orderType, float $qty): float
    {
        if ($unit === 'm' || $unit === 'job' || $orderType === 'transfer' || $orderType === 'service') {
            return 1;
        }

        return $qty;
    }

    private function tierSet(?string $id): array
    {
        return $this->rules['tierSets'][$id]['tiers'] ?? $this->rules['tierSets']['apparel']['tiers'] ?? [];
    }
}
