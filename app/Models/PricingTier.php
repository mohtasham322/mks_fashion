<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PricingTier extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'min' => 'decimal:2',
            'discount_pct' => 'decimal:2',
        ];
    }

    public function scopeForSet(Builder $query, string $tierSet): void
    {
        $query->where('tier_set', $tierSet)->orderBy('min');
    }
}
