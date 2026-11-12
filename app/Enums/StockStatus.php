<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum StockStatus: string
{
    use HasOptions;

    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';
    case MadeToOrder = 'made_to_order';
    case QuoteOnly = 'quote_only';

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In stock',
            self::LowStock => 'Low stock',
            self::OutOfStock => 'Out of stock',
            self::MadeToOrder => 'Made to order',
            self::QuoteOnly => 'Quote only',
        };
    }

    /** The prototype's badge classes use the status value itself as the tone. */
    public function tone(): string
    {
        return $this->value;
    }
}
