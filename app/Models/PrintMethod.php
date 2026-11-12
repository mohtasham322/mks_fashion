<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintMethod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'min_qty' => 'integer',
            'setup_fee_per_area' => 'decimal:2',
            'per_piece_sheet' => 'boolean',
        ];
    }

    public function areaPrices(): HasMany
    {
        return $this->hasMany(PrintMethodAreaPrice::class);
    }
}
