<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PaymentStatus: string
{
    use HasOptions;

    case Unpaid = 'unpaid';
    case Cod = 'cod';
    case TransferPending = 'transfer_pending';
    case Paid = 'paid';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::Cod => 'Cash on delivery',
            self::TransferPending => 'Bank transfer pending',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Unpaid, self::TransferPending => 'warn',
            self::Cod => 'info',
            self::Paid => 'success',
            self::Refunded => 'muted',
        };
    }
}
