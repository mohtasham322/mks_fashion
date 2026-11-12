<?php

namespace Database\Seeders;

use App\Models\PricingTier;
use App\Models\PrintArea;
use App\Models\PrintMethod;
use App\Models\ShippingMethod;
use App\Models\SizeSurcharge;
use Illuminate\Database\Seeder;

/**
 * Pricing rules ported from frontend/assets/js/data/pricing.js.
 * EVERY number is a placeholder for the MKS team to edit (Admin → Pricing rules).
 */
class PricingSeeder extends Seeder
{
    public function run(): void
    {
        // Quantity tiers: discount applies once the TOTAL quantity of a line reaches `min`.
        $tierSets = [
            'apparel' => ['Apparel', [[1, 0, 'Single / small order'], [12, 8, 'Small bulk'], [50, 14, 'Bulk'], [100, 20, 'Large bulk']]],
            'dtf' => ['DTF transfers / print stickers (per design, pieces)', [[1, 0, 'Single'], [25, 10, 'Batch'], [100, 18, 'Bulk'], [500, 25, 'Production run']]],
            // Minimums are LINEAR METRES for printing by the metre
            'meter' => ['Printing by the metre (linear metres)', [[0, 0, 'Standard'], [5, 8, '5 m+'], [10, 12, '10 m+'], [25, 18, '25 m+']]],
        ];
        foreach ($tierSets as $set => [$setLabel, $tiers]) {
            foreach ($tiers as [$min, $pct, $label]) {
                PricingTier::create(['tier_set' => $set, 'tier_set_label' => $setLabel, 'min' => $min, 'discount_pct' => $pct, 'label' => $label]);
            }
        }

        foreach (['2XL' => 100, '3XL' => 200] as $size => $amount) {
            SizeSurcharge::create(['size' => $size, 'amount' => $amount]);
        }

        $areas = [
            'front' => ['Front', 'front', 'Up to ~A3'],
            'back' => ['Back', 'back', 'Up to ~A3'],
            'left-chest' => ['Left chest', 'front', 'Up to ~4 × 4 in'],
            'left-sleeve' => ['Left sleeve', 'front', 'Up to ~3 × 3 in'],
            'right-sleeve' => ['Right sleeve', 'front', 'Up to ~3 × 3 in'],
        ];
        $areaIds = [];
        $sort = 0;
        foreach ($areas as $code => [$label, $view, $max]) {
            $areaIds[$code] = PrintArea::create(['code' => $code, 'label' => $label, 'view' => $view, 'max_size' => $max, 'sort' => $sort++])->id;
        }

        $methods = [
            'dtf' => ['DTF printing', 'DTF', 'Full-colour, fine detail, works on light and dark fabrics. Good for any quantity.', 1, 0, true,
                ['front' => 450, 'back' => 450, 'left-chest' => 220, 'left-sleeve' => 180, 'right-sleeve' => 180]],
            'screen' => ['Screen printing', 'Screen', 'Economical for larger runs of simple, solid-colour artwork. One-off screen setup per location.', 24, 2500, false,
                ['front' => 220, 'back' => 220, 'left-chest' => 140, 'left-sleeve' => 120, 'right-sleeve' => 120]],
        ];
        $sort = 0;
        foreach ($methods as $code => [$label, $short, $desc, $minQty, $setup, $perPieceSheet, $prices]) {
            $method = PrintMethod::create([
                'code' => $code, 'label' => $label, 'short' => $short, 'description' => $desc,
                'min_qty' => $minQty, 'setup_fee_per_area' => $setup, 'per_piece_sheet' => $perPieceSheet, 'sort' => $sort++,
            ]);
            foreach ($prices as $area => $price) {
                $method->areaPrices()->create(['print_area_id' => $areaIds[$area], 'price' => $price]);
            }
        }

        $sort = 0;
        foreach ([
            'standard' => ['Standard delivery', 250, 'Timeframe confirmed after order review.'],
            'express' => ['Express delivery', 600, 'Subject to availability in your city.'],
            'pickup' => ['Collect from studio', 0, 'We will message you when your order is ready.'],
        ] as $code => [$label, $fee, $note]) {
            ShippingMethod::create(['code' => $code, 'label' => $label, 'fee' => $fee, 'note' => $note, 'sort' => $sort++]);
        }
    }
}
