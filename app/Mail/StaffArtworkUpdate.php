<?php

namespace App\Mail;

use App\Models\ArtworkFile;

/** Staff: the customer approved a proof, asked for changes or uploaded artwork. */
class StaffArtworkUpdate extends StoreMailable
{
    public const ACTIONS = ['approved' => 'approved the proof', 'changes' => 'requested changes', 'uploaded' => 'uploaded artwork'];

    public function __construct(public ArtworkFile $artwork, public string $action) {}

    protected function subjectLine(): string
    {
        return 'Order '.$this->artwork->order->number.': customer '.(self::ACTIONS[$this->action] ?? 'updated artwork');
    }

    protected function viewName(): string
    {
        return 'emails.staff-artwork';
    }

    protected function data(): array
    {
        return ['artwork' => $this->artwork->loadMissing(['order', 'item']), 'action' => $this->action, 'actionText' => self::ACTIONS[$this->action] ?? 'updated artwork'];
    }
}
