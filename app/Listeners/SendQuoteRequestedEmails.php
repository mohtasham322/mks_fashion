<?php

namespace App\Listeners;

use App\Events\QuoteRequested;
use App\Mail\QuoteReceived;
use App\Mail\StaffNewQuote;
use App\Support\StoreMail;

class SendQuoteRequestedEmails
{
    public function handle(QuoteRequested $event): void
    {
        StoreMail::toCustomer($event->quote->contact['email'] ?? null, new QuoteReceived($event->quote));
        StoreMail::toStaff('newQuote', new StaffNewQuote($event->quote));
    }
}
