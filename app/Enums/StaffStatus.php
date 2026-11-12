<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum StaffStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Invited = 'invited';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Invited => 'Invited',
            self::Disabled => 'Disabled',
        };
    }
}
