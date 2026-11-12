<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Production / fulfilment status of an order.
 * Independent of PaymentStatus and artwork approval — never derive one from another.
 */
enum OrderStatus: string
{
    use HasOptions;

    case PendingReview = 'pending_review';
    case Confirmed = 'confirmed';
    case InProduction = 'in_production';
    case Ready = 'ready';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Order review',
            self::Confirmed => 'Confirmed',
            self::InProduction => 'In production',
            self::Ready => 'Ready',
            self::Shipped => 'Dispatched',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Maps to a .badge--{tone} CSS class. */
    public function tone(): string
    {
        return match ($this) {
            self::PendingReview, self::Confirmed => 'info',
            self::InProduction => 'custom',
            self::Ready, self::Shipped => 'success',
            self::Delivered => 'muted',
            self::Cancelled => 'danger',
        };
    }

    public function step(): int
    {
        return match ($this) {
            self::PendingReview => 1,
            self::Confirmed => 2,
            self::InProduction => 3,
            self::Ready => 4,
            self::Shipped => 5,
            self::Delivered => 6,
            self::Cancelled => 0,
        };
    }

    public function customerMessage(): string
    {
        return match ($this) {
            self::PendingReview => 'We have your order and are reviewing the details.',
            self::Confirmed => 'Order confirmed and scheduled.',
            self::InProduction => 'Your order is being printed.',
            self::Ready => 'Packed and ready for dispatch or pickup.',
            self::Shipped => 'On its way to you.',
            self::Delivered => 'Delivered.',
            self::Cancelled => 'This order was cancelled.',
        };
    }

    /** @return list<self> The normal forward flow (cancelled is off-flow). */
    public static function flow(): array
    {
        return [self::PendingReview, self::Confirmed, self::InProduction, self::Ready, self::Shipped, self::Delivered];
    }

    /** @return list<self> Statuses that still need production work. */
    public static function open(): array
    {
        return [self::PendingReview, self::Confirmed, self::InProduction, self::Ready];
    }
}
