<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Permission;
use App\Enums\StaffRole;
use App\Enums\StaffStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Customers and staff share this model. role === null → customer.
 * `role` and `staff_status` are deliberately NOT fillable (set them explicitly).
 */
#[Fillable([
    'name', 'email', 'password', 'phone', 'company', 'address', 'city',
    'postcode', 'country', 'marketing_opt_in',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'marketing_opt_in' => 'boolean',
            'tags' => 'array',
            'role' => StaffRole::class,
            'staff_status' => StaffStatus::class,
            'last_active_at' => 'datetime',
        ];
    }

    /* ---------------- Roles ---------------- */

    public function isStaff(): bool
    {
        return $this->role !== null && $this->staff_status !== StaffStatus::Disabled;
    }

    /** Only ACTIVE staff may open the admin (invited accounts must be activated first). */
    public function canAccessAdmin(): bool
    {
        return $this->role !== null && $this->staff_status === StaffStatus::Active;
    }

    public function isCustomer(): bool
    {
        return $this->role === null;
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->isStaff() && $this->role->can($permission);
    }

    public function scopeStaff(Builder $query): void
    {
        $query->whereNotNull('role');
    }

    public function scopeCustomers(Builder $query): void
    {
        $query->whereNull('role');
    }

    /* ---------------- Relations ---------------- */

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function artworkFiles(): HasMany
    {
        return $this->hasMany(ArtworkFile::class);
    }

    public function savedDesigns(): HasMany
    {
        return $this->hasMany(SavedDesign::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function internalNotes(): MorphMany
    {
        return $this->morphMany(InternalNote::class, 'notable')->latest();
    }
}
