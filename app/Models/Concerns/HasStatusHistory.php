<?php

namespace App\Models\Concerns;

use App\Models\InternalNote;
use App\Models\StatusHistory;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Status history + staff notes for orders, quotes and artwork.
 */
trait HasStatusHistory
{
    public function histories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'subject')->orderBy('created_at')->orderBy('id');
    }

    public function internalNotes(): MorphMany
    {
        return $this->morphMany(InternalNote::class, 'notable')->orderBy('created_at')->orderBy('id');
    }

    /** $actor: a User, or a label such as "Customer" / "System". */
    public function recordStatus(BackedEnum|string $status, ?string $note = null, User|string|null $actor = 'System'): StatusHistory
    {
        return $this->histories()->create([
            'status' => $status instanceof BackedEnum ? $status->value : $status,
            'note' => $note,
            'user_id' => $actor instanceof User ? $actor->id : null,
            'actor_name' => $actor instanceof User ? $actor->name : $actor,
        ]);
    }

    public function addInternalNote(string $body, User|string|null $author = null): InternalNote
    {
        return $this->internalNotes()->create([
            'body' => $body,
            'user_id' => $author instanceof User ? $author->id : null,
            'author_name' => $author instanceof User ? $author->name : $author,
        ]);
    }
}
