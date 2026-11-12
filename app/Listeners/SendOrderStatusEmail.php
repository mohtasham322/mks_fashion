<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Mail\OrderStatusUpdate;
use App\Support\StoreMail;

/** Only dispatched when staff leave "notify customer" ticked (OrderWorkflow::setStatus). */
class SendOrderStatusEmail
{
    public function handle(OrderStatusChanged $event): void
    {
        StoreMail::toCustomer($event->order->contact['email'] ?? null, new OrderStatusUpdate($event->order, $event->to));
    }
}
