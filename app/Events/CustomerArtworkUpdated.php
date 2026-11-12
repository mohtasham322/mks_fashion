<?php

namespace App\Events;

use App\Models\ArtworkFile;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** The customer approved a proof, requested changes or uploaded a file (action: approved | changes | uploaded). */
class CustomerArtworkUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public ArtworkFile $artwork, public string $action) {}
}
