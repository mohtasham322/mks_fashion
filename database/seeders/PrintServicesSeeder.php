<?php

namespace Database\Seeders;

use App\Models\MeterPrice;
use App\Models\PrintMaterial;
use App\Models\PrintSizeBand;
use App\Models\RollWidth;
use Illuminate\Database\Seeder;

/**
 * Print-only services (pricing.js → printOnly). Scalar rules are in SettingsSeeder ("print_only").
 * A linear metre = 1 metre of roll LENGTH at the chosen roll width (not a square metre).
 */
class PrintServicesSeeder extends Seeder
{
    public function run(): void
    {
        $materials = [
            ['dtf-film', 'DTF heat transfer (film)', 'transfer', false, 1, 'Printed on film and heat-pressed onto fabric. Not self-adhesive.'],
            ['uv-dtf', 'UV DTF print sticker (self-adhesive)', 'sticker', true, 1.35, 'Peel-and-stick print for hard surfaces (cups, bottles, boxes). Not for fabric.'],
        ];
        $materialIds = [];
        foreach ($materials as $sort => [$code, $label, $kind, $adhesive, $multiplier, $note]) {
            $materialIds[$code] = PrintMaterial::create([
                'code' => $code, 'label' => $label, 'kind' => $kind, 'is_adhesive' => $adhesive,
                'for_pieces' => true, 'for_meter' => true, 'piece_multiplier' => $multiplier,
                'note' => $note, 'active' => true, 'sort' => $sort,
            ])->id;
        }

        $bands = [
            ['b1', 'Logo', 8, 8, 60],
            ['b2', 'Small', 15, 15, 120],
            ['b3', 'A4', 21, 29.7, 260],
            ['b4', 'A3', 29.7, 42, 480],
            ['b5', 'Oversize', 40, 55, 750],
        ];
        foreach ($bands as $sort => [$code, $label, $w, $h, $price]) {
            PrintSizeBand::create(['code' => $code, 'label' => $label, 'max_w_cm' => $w, 'max_h_cm' => $h, 'price_per_piece' => $price, 'sort' => $sort]);
        }

        $widthIds = [];
        foreach ([['rw58', 'Wide roll', 58], ['rw30', 'Narrow roll', 30]] as $sort => [$code, $label, $cm]) {
            $widthIds[$code] = RollWidth::create(['code' => $code, 'label' => $label, 'width_cm' => $cm, 'active' => true, 'sort' => $sort])->id;
        }

        // Price per LINEAR metre, by material and roll width
        $prices = [
            'dtf-film' => ['rw58' => 1800, 'rw30' => 1100],
            'uv-dtf' => ['rw58' => 2600, 'rw30' => 1600],
        ];
        foreach ($prices as $material => $byWidth) {
            foreach ($byWidth as $width => $price) {
                MeterPrice::create([
                    'print_material_id' => $materialIds[$material],
                    'roll_width_id' => $widthIds[$width],
                    'price_per_linear_m' => $price,
                ]);
            }
        }
    }
}
