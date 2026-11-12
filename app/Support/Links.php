<?php

namespace App\Support;

use App\Models\Product;

final class Links
{
    /** Builder URL for a custom product — print-only products open their own path (ui.customizeUrl). */
    public static function customize(Product $p, ?string $color = null): string
    {
        return match ($p->customizationMode()) {
            'transfers' => route('customize', ['path' => 'transfers']),
            'meter' => route('customize', ['path' => 'meter']),
            default => route('customize', array_filter(['path' => 'garment', 'product' => $p->slug, 'color' => $color])),
        };
    }
}
