<?php

namespace App\Mail;

use App\Enums\QuoteStatus;
use App\Models\Quote;

/** Customer: the quote was sent (prices + accept link) or the request was declined. */
class QuoteReady extends StoreMailable
{
    public function __construct(public Quote $quote) {}

    protected function subjectLine(): string
    {
        return $this->quote->status === QuoteStatus::Rejected
            ? 'Update on your quote request '.$this->quote->number
            : 'Your quote '.$this->quote->number.' is ready';
    }

    protected function viewName(): string
    {
        return 'emails.quote-ready';
    }

    protected function data(): array
    {
        $this->quote->loadMissing(['lines', 'histories']);
        $reason = $this->quote->status === QuoteStatus::Rejected
            ? $this->quote->histories->sortByDesc('id')->first()?->note
            : null;

        return ['quote' => $this->quote, 'rejected' => $this->quote->status === QuoteStatus::Rejected, 'reason' => $reason];
    }
}
