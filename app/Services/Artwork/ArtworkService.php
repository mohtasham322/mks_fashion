<?php

namespace App\Services\Artwork;

use App\Enums\ArtworkStatus;
use App\Events\CustomerArtworkUpdated;
use App\Models\ArtworkFile;
use App\Models\User;
use App\Services\Cart\CartException;
use Illuminate\Http\UploadedFile;
use App\Support\PrivateFiles;

/**
 * Customer-side artwork actions (api.js artwork.setStatus / upload).
 * Artwork approval is tracked on its own and NEVER changes the order's production or payment status —
 * staff move production forward themselves (admin screens show when all artwork is approved).
 */
class ArtworkService
{
    public function approve(ArtworkFile $artwork, User $customer): void
    {
        $this->assertOwner($artwork, $customer);
        if ($artwork->status !== ArtworkStatus::ProofSent) {
            throw new CartException('There is no proof waiting for approval on this artwork.');
        }
        $artwork->update(['status' => ArtworkStatus::Approved]);
        $artwork->recordStatus(ArtworkStatus::Approved, 'Approved by customer in account.', 'Customer');
        CustomerArtworkUpdated::dispatch($artwork, 'approved');
    }

    public function requestChanges(ArtworkFile $artwork, User $customer, string $note): void
    {
        $this->assertOwner($artwork, $customer);
        $note = trim($note);
        if (mb_strlen($note) < 5) {
            throw new CartException('Please describe the change (at least 5 characters).');
        }
        if ($artwork->status !== ArtworkStatus::ProofSent) {
            throw new CartException('Changes can be requested once a proof has been sent.');
        }
        $artwork->update(['status' => ArtworkStatus::ChangesRequested, 'customer_notes' => $note]);
        $artwork->recordStatus(ArtworkStatus::ChangesRequested, $note, 'Customer');
        CustomerArtworkUpdated::dispatch($artwork, 'changes');
    }

    /** Late upload for an "artwork to follow" record (or a replacement while changes are requested). */
    public function upload(ArtworkFile $artwork, User $customer, UploadedFile $file): void
    {
        $this->assertOwner($artwork, $customer);
        if (! in_array($artwork->status, [ArtworkStatus::AwaitingUpload, ArtworkStatus::ChangesRequested], true)) {
            throw new CartException('This artwork is already with the team.');
        }
        $meta = PrivateFiles::store($file);
        $artwork->update([
            'file_name' => $meta['fileName'],
            'file_size' => $meta['fileSize'],
            'mime' => $meta['type'],
            'file_path' => $meta['path'],
            'preview_path' => $meta['preview'] ? $meta['path'] : null,
            'status' => ArtworkStatus::InReview,
        ]);
        $artwork->recordStatus(ArtworkStatus::InReview, 'File uploaded by customer.', 'Customer');
        CustomerArtworkUpdated::dispatch($artwork, 'uploaded');
    }

    private function assertOwner(ArtworkFile $artwork, User $customer): void
    {
        $ownerId = $artwork->user_id ?? $artwork->order?->user_id;
        abort_unless($ownerId === $customer->id, 404);
    }
}
