<?php

namespace App\Mail;

use App\Models\Quote;

/** Staff: a new quote request arrived. */
class StaffNewQuote extends StoreMailable
{
    public function __construct(public Quote $quote) {}

    protected function subjectLine(): string
    {
        return 'New quote request '.$this->quote->number.' from '.($this->quote->contact['name'] ?? 'a customer');
    }

    protected function viewName(): string
    {
        return 'emails.staff-new-quote';
    }

    protected function data(): array
    {
        return ['quote' => $this->quote->loadMissing(['items', 'files'])];
    }
}
