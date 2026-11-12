<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Mail\OrderConfirmation;
use App\Mail\StaffNewOrder;
use App\Support\StoreMail;

class SendOrderPlacedEmails
{
    public function handle(OrderPlaced $event): void
    {
        StoreMail::toCustomer($event->order->contact['email'] ?? null, new OrderConfirmation($event->order));
        StoreMail::toStaff('newOrder', new StaffNewOrder($event->order));
    }
}
