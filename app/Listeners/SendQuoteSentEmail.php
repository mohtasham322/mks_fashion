<?php

namespace App\Listeners;

use App\Events\QuoteSent;
use App\Mail\QuoteReady;
use App\Support\StoreMail;

/** Quote sent with prices, or request declined (QuoteWorkflow dispatches QuoteSent for both). */
class SendQuoteSentEmail
{
    public function handle(QuoteSent $event): void
    {
        StoreMail::toCustomer($event->quote->contact['email'] ?? null, new QuoteReady($event->quote));
    }
}
