<?php

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;

/** Customer: production status changed (only when staff tick "notify customer"). */
class OrderStatusUpdate extends StoreMailable
{
    public function __construct(public Order $order, public OrderStatus $status) {}

    protected function subjectLine(): string
    {
        return 'Order '.$this->order->number.': '.$this->status->label();
    }

    protected function viewName(): string
    {
        return 'emails.order-status';
    }

    protected function data(): array
    {
        return ['order' => $this->order, 'to' => $this->status];
    }
}
