<?php

namespace App\Mail;

use App\Models\Order;

/** Staff: a new order was placed. */
class StaffNewOrder extends StoreMailable
{
    public function __construct(public Order $order) {}

    protected function subjectLine(): string
    {
        return 'New order '.$this->order->number.' — '.money($this->order->total);
    }

    protected function viewName(): string
    {
        return 'emails.staff-new-order';
    }

    protected function data(): array
    {
        return ['order' => $this->order->loadMissing('items')];
    }
}
