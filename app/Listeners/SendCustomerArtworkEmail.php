<?php

namespace App\Listeners;

use App\Events\CustomerArtworkUpdated;
use App\Mail\StaffArtworkUpdate;
use App\Support\StoreMail;

class SendCustomerArtworkEmail
{
    public function handle(CustomerArtworkUpdated $event): void
    {
        StoreMail::toStaff('artworkChange', new StaffArtworkUpdate($event->artwork, $event->action));
    }
}
