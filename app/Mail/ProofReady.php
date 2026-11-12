<?php

namespace App\Mail;

use App\Models\ArtworkFile;

/** Customer: a proof is ready to approve. */
class ProofReady extends StoreMailable
{
    public function __construct(public ArtworkFile $artwork) {}

    protected function subjectLine(): string
    {
        return 'Your proof is ready — order '.$this->artwork->order->number;
    }

    protected function viewName(): string
    {
        return 'emails.proof-ready';
    }

    protected function data(): array
    {
        $this->artwork->loadMissing(['order', 'item', 'proofs']);

        return ['artwork' => $this->artwork, 'proof' => $this->artwork->proofs->last()];
    }
}
