<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum QuoteStatus: string
{
    use HasOptions;

    case New = 'new';
    case Reviewing = 'reviewing';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Converted = 'converted';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewing => 'In review',
            self::Quoted => 'Quote sent',
            self::Accepted => 'Accepted',
            self::Rejected => 'Declined',
            self::Converted => 'Converted to order',
            self::Expired => 'Expired',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Reviewing => 'warn',
            self::Quoted => 'custom',
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Converted, self::Expired => 'muted',
        };
    }

    /** @return list<self> */
    public static function pending(): array
    {
        return [self::New, self::Reviewing];
    }
}
