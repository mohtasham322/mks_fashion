<?php

namespace App\Services\Pricing;

use App\Models\MeterPrice;
use App\Models\PricingTier;
use App\Models\PrintArea;
use App\Models\PrintMaterial;
use App\Models\PrintMethod;
use App\Models\PrintSizeBand;
use App\Models\RollWidth;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\SizeSurcharge;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the pricing `rules` array from the database in EXACTLY the shape of the
 * prototype's MKS.data.pricing object (camelCase keys), so:
 *   - the PHP PricingService is a line-by-line port of pricing-engine.js, and
 *   - the same array can be handed to the builder JS later (@json(PricingRules::get())).
 *
 * Cached forever; call PricingRules::flush() after any admin change to pricing tables.
 */
final class PricingRules
{
    private const CACHE_KEY = 'pricing.rules';

    public static function get(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => self::build());
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private static function build(): array
    {
        $tierSets = [];
        foreach (PricingTier::query()->orderBy('tier_set')->orderBy('min')->get() as $t) {
            $tierSets[$t->tier_set]['label'] ??= $t->tier_set_label ?? $t->tier_set;
            $tierSets[$t->tier_set]['tiers'][] = [
                'min' => (float) $t->min, 'discountPct' => (float) $t->discount_pct, 'label' => $t->label,
            ];
        }

        $printAreas = PrintArea::query()->orderBy('sort')->get()->mapWithKeys(fn (PrintArea $a) => [
            $a->code => ['label' => $a->label, 'view' => $a->view, 'maxSize' => $a->max_size],
        ])->all();

        $printMethods = PrintMethod::query()->with('areaPrices.area')->orderBy('sort')->get()->mapWithKeys(fn (PrintMethod $m) => [
            $m->code => [
                'label' => $m->label, 'short' => $m->short, 'description' => $m->description,
                'minQty' => (int) $m->min_qty, 'setupFeePerArea' => (float) $m->setup_fee_per_area,
                'perPieceSheet' => (bool) $m->per_piece_sheet,
                'areaPrices' => $m->areaPrices->mapWithKeys(fn ($p) => [$p->area->code => (float) $p->price])->all(),
            ],
        ])->all();

        $printOnly = Setting::get('print_only', []);
        $printOnly['materials'] = PrintMaterial::query()->orderBy('sort')->get()->map(fn (PrintMaterial $m) => [
            'id' => $m->code, 'label' => $m->label, 'kind' => $m->kind, 'adhesive' => (bool) $m->is_adhesive,
            'active' => (bool) $m->active, 'forPieces' => (bool) $m->for_pieces, 'forMeter' => (bool) $m->for_meter,
            'pieceMultiplier' => (float) $m->piece_multiplier, 'note' => $m->note,
        ])->all();
        $printOnly['transfers']['sizeBands'] = PrintSizeBand::query()->orderBy('sort')->get()->map(fn (PrintSizeBand $b) => [
            'id' => $b->code, 'label' => $b->label, 'maxW' => (float) $b->max_w_cm, 'maxH' => (float) $b->max_h_cm, 'price' => (float) $b->price_per_piece,
        ])->all();
        $printOnly['meter']['rollWidths'] = RollWidth::query()->orderBy('sort')->get()->map(fn (RollWidth $r) => [
            'id' => $r->code, 'label' => $r->label, 'widthCm' => (float) $r->width_cm, 'active' => (bool) $r->active,
        ])->all();
        $ppm = [];
        foreach (MeterPrice::query()->with(['material', 'rollWidth'])->get() as $mp) {
            $ppm[$mp->material->code][$mp->rollWidth->code] = (float) $mp->price_per_linear_m;
        }
        $printOnly['meter']['pricePerMeter'] = $ppm;

        return [
            'currency' => Setting::get('store.currencyCode', 'PKR'),
            'tierSets' => $tierSets,
            'sizeSurcharges' => SizeSurcharge::query()->pluck('amount', 'size')->map(fn ($v) => (float) $v)->all(),
            'printAreas' => $printAreas,
            'printMethods' => $printMethods,
            'quoteRules' => Setting::get('quote_rules', []),
            'shippingMethods' => ShippingMethod::query()->active()->get()->map(fn (ShippingMethod $m) => [
                'id' => $m->code, 'label' => $m->label, 'fee' => (float) $m->fee, 'note' => $m->note,
            ])->all(),
            'taxNote' => Setting::get('tax_note'),
            'printOnly' => $printOnly,
        ];
    }
}
