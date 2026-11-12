<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintMethodAreaPrice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PrintMethod::class, 'print_method_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(PrintArea::class, 'print_area_id');
    }
}
