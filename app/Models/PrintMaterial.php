<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintMaterial extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_adhesive' => 'boolean',
            'for_pieces' => 'boolean',
            'for_meter' => 'boolean',
            'piece_multiplier' => 'decimal:3',
            'active' => 'boolean',
        ];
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
