<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Payment methods offered at checkout. Only COD and bank transfer for launch;
 * add gateway cases here later (e.g. Card) and enable them in store settings.
 */
enum PaymentMethod: string
{
    use HasOptions;

    case Cod = 'cod';
    case BankTransfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on delivery',
            self::BankTransfer => 'Bank transfer',
        };
    }

    /** Payment status a new order starts with for this method. */
    public function initialPaymentStatus(): PaymentStatus
    {
        return match ($this) {
            self::Cod => PaymentStatus::Cod,
            self::BankTransfer => PaymentStatus::TransferPending,
        };
    }
}
