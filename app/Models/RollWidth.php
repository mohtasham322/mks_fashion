<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RollWidth extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'width_cm' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function widthInches(): float
    {
        return round((float) $this->width_cm / 2.54, 1);
    }

    public function meterPrices(): HasMany
    {
        return $this->hasMany(MeterPrice::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort');
    }
}
