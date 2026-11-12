<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PricingModel: string
{
    use HasOptions;

    case Garment = 'garment';       // base price + sizes + print areas
    case Variant = 'variant';       // base price + option deltas (non-garment items)
    case PrintQty = 'print-qty';    // print-only, pieces by size band
    case PrintMeter = 'print-meter'; // print-only, linear metres at a roll width

    public function label(): string
    {
        return match ($this) {
            self::Garment => 'Garment (sizes + print areas)',
            self::Variant => 'Variant (options)',
            self::PrintQty => 'Print only — by quantity',
            self::PrintMeter => 'Print only — by the metre',
        };
    }
}
