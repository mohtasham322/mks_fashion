<?php

namespace App\Mail;

use App\Models\Quote;

/** Customer: quote request received. */
class QuoteReceived extends StoreMailable
{
    public function __construct(public Quote $quote) {}

    protected function subjectLine(): string
    {
        return 'We received your quote request '.$this->quote->number;
    }

    protected function viewName(): string
    {
        return 'emails.quote-received';
    }

    protected function data(): array
    {
        return ['quote' => $this->quote->loadMissing('items')];
    }
}
