<?php

namespace App\Models;

use App\Enums\ArtworkStatus;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Files are stored on the private "local" disk. Serve them through a signed route,
 * never via a public URL. Approval status never changes production/payment status.
 */
class ArtworkFile extends Model
{
    use HasStatusHistory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ArtworkStatus::class,
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'qty' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(ArtworkProof::class)->orderBy('created_at');
    }

    public function scopeNeedsStaffAction(Builder $query): void
    {
        $query->whereIn('status', ArtworkStatus::needsStaffAction());
    }

    public function isPrintOnly(): bool
    {
        return in_array($this->kind, ['design', 'gang-sheet'], true);
    }
}
