<?php

namespace App\Events;

use App\Models\Quote;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Staff sent (or rejected) a quote. Phase 6 adds the customer email listener. */
class QuoteSent implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Quote $quote) {}
}
