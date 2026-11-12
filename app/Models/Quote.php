<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    use HasStatusHistory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'contact' => 'array',
            'deadline' => 'date',
            'layout_review' => 'boolean',
            'draft_started_at' => 'datetime',
            'draft_discount' => 'decimal:2',
            'draft_shipping' => 'decimal:2',
            'valid_days' => 'integer',
            'layout' => 'array',
            'quoted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /* ---------------- Relations ---------------- */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('sort')->orderBy('id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('sort')->orderBy('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(QuoteFile::class);
    }

    /* ---------------- Draft totals (same maths as the prototype) ---------------- */

    public function hasDraft(): bool
    {
        return $this->draft_started_at !== null || $this->lines->isNotEmpty();
    }

    public function draftSubtotal(): float
    {
        return (float) $this->lines->sum(fn (QuoteLine $l) => $l->lineTotal());
    }

    /** Total including draft shipping (admin view / convert to order). */
    public function draftTotal(): float
    {
        return max(0, $this->draftSubtotal() - (float) $this->draft_discount + (float) $this->draft_shipping);
    }

    /** Price of the "quoted job" cart line — delivery is chosen at checkout, so shipping excluded. */
    public function cartLineTotal(): float
    {
        return round(max(0, $this->draftSubtotal() - (float) $this->draft_discount));
    }

    public function validUntil(): ?\Illuminate\Support\Carbon
    {
        return $this->quoted_at && $this->valid_days ? $this->quoted_at->copy()->addDays($this->valid_days) : null;
    }
}
