<?php

namespace App\Mail;

use App\Models\Order;

/** Customer: order received (COD / bank transfer instructions). */
class OrderConfirmation extends StoreMailable
{
    public function __construct(public Order $order) {}

    protected function subjectLine(): string
    {
        return 'Order '.$this->order->number.' received — thank you';
    }

    protected function viewName(): string
    {
        return 'emails.order-confirmation';
    }

    protected function data(): array
    {
        return ['order' => $this->order->loadMissing('items')];
    }
}
