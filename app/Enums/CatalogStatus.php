<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Visibility of products and categories. */
enum CatalogStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Draft = 'draft';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Draft => 'Draft',
            self::Archived => 'Archived',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Draft => 'warn',
            self::Archived => 'muted',
        };
    }
}
