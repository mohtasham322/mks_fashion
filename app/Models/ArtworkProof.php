<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtworkProof extends Model
{
    protected $guarded = ['id'];

    public function artwork(): BelongsTo
    {
        return $this->belongsTo(ArtworkFile::class, 'artwork_file_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
