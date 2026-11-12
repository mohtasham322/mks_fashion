<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintArea extends Model
{
    protected $guarded = ['id'];

    public function prices(): HasMany
    {
        return $this->hasMany(PrintMethodAreaPrice::class);
    }
}
