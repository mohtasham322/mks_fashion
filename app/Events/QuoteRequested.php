<?php

namespace App\Events;

use App\Models\Quote;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Fired once a quote request is committed. Phase 6 adds listeners (staff notification). */
class QuoteRequested implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Quote $quote) {}
}
