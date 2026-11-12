<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Staff role stored on users.role. NULL role = customer account.
 */
enum StaffRole: string
{
    use HasOptions;

    case Admin = 'admin';
    case Manager = 'manager';
    case Production = 'production';
    case Support = 'support';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::Production => 'Production',
            self::Support => 'Support',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Full access including settings and staff.',
            self::Manager => 'Orders, quotes, products, pricing and customers.',
            self::Production => 'Orders and artwork queue; cannot change pricing.',
            self::Support => 'Customers, quotes and order notes.',
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($this, $permission->roles(), true);
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return array_values(array_filter(Permission::cases(), fn (Permission $p) => $this->can($p)));
    }
}
