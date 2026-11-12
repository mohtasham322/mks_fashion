<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * What kind of line an item is — drives units, specs and production grouping.
 */
enum OrderType: string
{
    use HasOptions;

    case Standard = 'standard';
    case Custom = 'custom';
    case Transfer = 'transfer';
    case Meter = 'meter';
    case Quote = 'quote';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Ready-made',
            self::Custom => 'Custom printed',
            self::Transfer => 'Print only — transfers / stickers',
            self::Meter => 'Print only — by the metre',
            self::Quote => 'Quoted job',
            self::Service => 'Service / fee',
        };
    }

    /** Ordering unit: pcs, m (linear metres) or job. */
    public function unit(): string
    {
        return match ($this) {
            self::Standard, self::Custom, self::Transfer => 'pcs',
            self::Meter => 'm',
            self::Quote, self::Service => 'job',
        };
    }

    public function isPrintOnly(): bool
    {
        return $this === self::Transfer || $this === self::Meter;
    }

    /** Only ready-made lines ever reduce garment stock. */
    public function affectsStock(): bool
    {
        return $this === self::Standard;
    }
}
