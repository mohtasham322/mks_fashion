<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintSizeBand extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'max_w_cm' => 'decimal:2',
            'max_h_cm' => 'decimal:2',
            'price_per_piece' => 'decimal:2',
        ];
    }

    /** A design fits if it fits either way round (rotation allowed). Sizes in cm. */
    public function fits(float $widthCm, float $heightCm): bool
    {
        $w = (float) $this->max_w_cm;
        $h = (float) $this->max_h_cm;

        return ($widthCm <= $w && $heightCm <= $h) || ($widthCm <= $h && $heightCm <= $w);
    }
}
