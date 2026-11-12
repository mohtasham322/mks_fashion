<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Roll-up of all artwork records on an order item or order (computed, not stored).
 */
enum ArtworkSummary: string
{
    use HasOptions;

    case NotRequired = 'not_required';
    case AwaitingUpload = 'awaiting_upload';
    case InReview = 'in_review';
    case ProofSent = 'proof_sent';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::NotRequired => 'No artwork needed',
            self::AwaitingUpload => 'Artwork needed',
            self::InReview => 'Artwork in review',
            self::ProofSent => 'Proof with customer',
            self::ChangesRequested => 'Changes requested',
            self::Approved => 'Artwork approved',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::NotRequired => 'muted',
            self::AwaitingUpload => 'warn',
            self::InReview => 'info',
            self::ProofSent => 'custom',
            self::ChangesRequested => 'danger',
            self::Approved => 'success',
        };
    }

    /**
     * Same precedence as the prototype: the "worst" status wins.
     *
     * @param  iterable<ArtworkStatus>  $statuses
     */
    public static function fromStatuses(iterable $statuses, bool $required): self
    {
        $list = [];
        foreach ($statuses as $s) {
            $list[] = $s instanceof ArtworkStatus ? $s : ArtworkStatus::from($s);
        }

        if ($list === []) {
            return $required ? self::AwaitingUpload : self::NotRequired;
        }

        $precedence = [
            ArtworkStatus::ChangesRequested,
            ArtworkStatus::AwaitingUpload,
            ArtworkStatus::InReview,
            ArtworkStatus::ProofSent,
        ];

        foreach ($precedence as $candidate) {
            if (in_array($candidate, $list, true)) {
                return self::from($candidate->value);
            }
        }

        return self::Approved;
    }
}
