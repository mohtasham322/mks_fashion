<?php

namespace App\Services\Admin;

use App\Enums\ArtworkStatus;
use App\Events\ProofSent;
use App\Models\ArtworkFile;
use App\Models\User;
use App\Support\PrivateFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Staff artwork review (api.js artwork.addProof / setStatus).
 * Approval status is independent: it never moves production or payment.
 */
class ArtworkWorkflow
{
    /** Send a proof. Without a new file, the customer's own file is re-used as the proof preview. */
    public function sendProof(ArtworkFile $artwork, ?UploadedFile $file, string $note, User $staff): void
    {
        DB::transaction(function () use ($artwork, $file, $note, $staff) {
            $meta = $file ? PrivateFiles::store($file, 'artwork/proofs') : null;
            $artwork->proofs()->create([
                'user_id' => $staff->id,
                'author_name' => $staff->name,
                'file_name' => $meta['fileName'] ?? $artwork->file_name,
                'file_path' => $meta['path'] ?? $artwork->file_path,
                'preview_path' => $meta ? ($meta['preview'] ? $meta['path'] : null) : $artwork->preview_path,
                'note' => trim($note),
            ]);
            $artwork->update(['status' => ArtworkStatus::ProofSent]);
            $artwork->recordStatus(ArtworkStatus::ProofSent, trim($note), $staff);
        });
        ProofSent::dispatch($artwork);
    }

    public function requestRevision(ArtworkFile $artwork, string $note, User $staff): void
    {
        DB::transaction(function () use ($artwork, $note, $staff) {
            $artwork->update(['status' => ArtworkStatus::ChangesRequested]);
            $artwork->recordStatus(ArtworkStatus::ChangesRequested, trim($note), $staff);
        });
    }

    public function approve(ArtworkFile $artwork, ?string $note, User $staff): void
    {
        DB::transaction(function () use ($artwork, $note, $staff) {
            $artwork->update(['status' => ArtworkStatus::Approved]);
            $artwork->recordStatus(ArtworkStatus::Approved, trim((string) $note) ?: 'Approved by staff.', $staff);
        });
    }
}
