<?php

namespace App\Events;

use App\Models\ArtworkFile;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A proof is waiting for the customer. Phase 6 adds the customer email listener. */
class ProofSent implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public ArtworkFile $artwork) {}
}
