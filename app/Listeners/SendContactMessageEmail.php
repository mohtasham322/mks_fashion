<?php

namespace App\Listeners;

use App\Events\ContactMessageReceived;
use App\Mail\StaffContactMessage;
use App\Support\StoreMail;

/** Contact messages always reach the team (they are customer questions, not an optional alert). */
class SendContactMessageEmail
{
    public function handle(ContactMessageReceived $event): void
    {
        StoreMail::toStaff('contactMessage', new StaffContactMessage($event->contactMessage));
    }
}
