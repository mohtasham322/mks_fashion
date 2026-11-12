<?php

namespace App\Listeners;

use App\Events\ProofSent;
use App\Mail\ProofReady;
use App\Support\StoreMail;

class SendProofEmail
{
    public function handle(ProofSent $event): void
    {
        $order = $event->artwork->order;
        StoreMail::toCustomer($order?->contact['email'] ?? $event->artwork->customer?->email, new ProofReady($event->artwork));
    }
}
