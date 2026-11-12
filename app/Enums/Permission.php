<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Admin permissions. The role matrix is fixed in code (as in the prototype);
 * register each case as a Gate in AppServiceProvider when building the admin.
 */
enum Permission: string
{
    use HasOptions;

    case Orders = 'orders';
    case Quotes = 'quotes';
    case Artwork = 'artwork';
    case Products = 'products';
    case Pricing = 'pricing';
    case Customers = 'customers';
    case Discounts = 'discounts';
    case Content = 'content';
    case Settings = 'settings';

    public function label(): string
    {
        return match ($this) {
            self::Orders => 'View & update orders',
            self::Quotes => 'Manage quotes',
            self::Artwork => 'Review artwork & proofs',
            self::Products => 'Edit products & inventory',
            self::Pricing => 'Edit pricing rules',
            self::Customers => 'View customers',
            self::Discounts => 'Manage discounts',
            self::Content => 'Edit homepage content',
            self::Settings => 'Store settings & staff',
        };
    }

    /** @return list<StaffRole> */
    public function roles(): array
    {
        return match ($this) {
            self::Orders => [StaffRole::Admin, StaffRole::Manager, StaffRole::Production, StaffRole::Support],
            self::Quotes => [StaffRole::Admin, StaffRole::Manager, StaffRole::Support],
            self::Artwork => [StaffRole::Admin, StaffRole::Manager, StaffRole::Production],
            self::Products, self::Pricing, self::Discounts, self::Content => [StaffRole::Admin, StaffRole::Manager],
            self::Customers => [StaffRole::Admin, StaffRole::Manager, StaffRole::Support],
            self::Settings => [StaffRole::Admin],
        };
    }
}
