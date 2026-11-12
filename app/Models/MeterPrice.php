<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Price per LINEAR metre for a material at a roll width (not per square metre). */
class MeterPrice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price_per_linear_m' => 'decimal:2'];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(PrintMaterial::class, 'print_material_id');
    }

    public function rollWidth(): BelongsTo
    {
        return $this->belongsTo(RollWidth::class);
    }
}
