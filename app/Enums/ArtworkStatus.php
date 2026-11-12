<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Approval status of a single artwork file.
 * Changing it never moves the order's production or payment status.
 */
enum ArtworkStatus: string
{
    use HasOptions;

    case AwaitingUpload = 'awaiting_upload';
    case InReview = 'in_review';
    case ProofSent = 'proof_sent';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingUpload => 'Artwork needed',
            self::InReview => 'In review',
            self::ProofSent => 'Proof ready',
            self::ChangesRequested => 'Changes requested',
            self::Approved => 'Approved',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::AwaitingUpload => 'warn',
            self::InReview => 'info',
            self::ProofSent => 'custom',
            self::ChangesRequested => 'danger',
            self::Approved => 'success',
        };
    }

    public function customerMessage(): string
    {
        return match ($this) {
            self::AwaitingUpload => 'Please send your artwork.',
            self::InReview => 'Our team is checking your file.',
            self::ProofSent => 'A proof is ready for you to approve.',
            self::ChangesRequested => 'Changes requested — the team will send a new proof.',
            self::Approved => 'Artwork approved for print.',
        };
    }

    /** @return list<self> Statuses where staff need to act. */
    public static function needsStaffAction(): array
    {
        return [self::InReview, self::ChangesRequested, self::AwaitingUpload];
    }
}
