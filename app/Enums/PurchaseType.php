<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PurchaseType: string
{
    use HasOptions;

    case Standard = 'standard';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Ready-made',
            self::Custom => 'Custom print',
        };
    }
}
